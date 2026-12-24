<?php

namespace App\Services;

use App\Libraries\ArenaRepository;
use App\Models\AuditLogModel;

/**
 * Centralized transactional domain service for SKY RINK.
 * Enforces booking validation, dynamic pricing, per-ticket item selections,
 * quota/inventory locking & restoration, payment/ticket state machines,
 * and active shoe rental lifecycle.
 */
class ArenaService
{
    public const ALLOWED_PAYMENT_METHODS = ['Cash', 'QRIS', 'Kartu Debit', 'Kartu Kredit'];
    public const RESERVATION_TTL_MINUTES = 15;

    /**
     * Collision-free atomic sequence generator backed by code_sequences.
     */
    public static function nextCode(string $prefix, string $dateTag = ''): string
    {
        $db     = ArenaRepository::db();
        $seqKey = $dateTag !== '' ? ($prefix . '-' . $dateTag) : ($prefix . '-GLOBAL');
        $now    = date('Y-m-d H:i:s');

        $db->query(
            'INSERT INTO code_sequences (seq_key, current_val, updated_at) VALUES (?, LAST_INSERT_ID(1), ?)
             ON DUPLICATE KEY UPDATE current_val = LAST_INSERT_ID(current_val + 1), updated_at = ?',
            [$seqKey, $now, $now]
        );
        $val = (int) $db->query('SELECT LAST_INSERT_ID() AS seq')->getRowArray()['seq'];
        $pad = str_pad((string) $val, 3, '0', STR_PAD_LEFT);

        return $dateTag !== '' ? "{$prefix}-{$dateTag}-{$pad}" : "{$prefix}-{$pad}";
    }

    public static function isValidDate(string $date): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * Compute slot status from filled/quota (never overrides 'Sesi telah Selesai').
     */
    public static function computeSlotStatus(int $filled, int $quota, string $currentStatus): string
    {
        if ($currentStatus === 'Sesi telah Selesai') {
            return 'Sesi telah Selesai';
        }
        if ($filled >= $quota) {
            return 'Penuh';
        }
        if ($filled >= (int) ceil($quota * 0.8)) {
            return 'Hampir Penuh';
        }
        return 'Tersedia';
    }

    /**
     * Atomically create a Customer Online or Kasir Walk-In order with per-ticket selections,
     * dynamic DB pricing, quota locking, and inventory deduction/reservation.
     *
     * @param array $input [
     *   'actor_db_id' => int,
     *   'user_db_id' => int|null,
     *   'customer_name' => string,
     *   'source' => 'Online'|'Walk-In',
     *   'tanggal' => 'Y-m-d',
     *   'session_code' => string,
     *   'tickets' => list<array{shoe_size: string, unknown_shoe_size?: bool, aid_code?: string, locker_code?: string}>,
     *   'gloves_qty' => int,
     *   'socks_qty' => int,
     * ]
     *
     * @return array{ok: bool, error?: string, order_code?: string, order_db_id?: int, total_amount?: int}
     */
    public static function createOrder(array $input): array
    {
        $db          = ArenaRepository::db();
        $tanggal     = (string) ($input['tanggal'] ?? '');
        $sessionCode = (string) ($input['session_code'] ?? '');
        $source      = in_array($input['source'] ?? '', ['Online', 'Walk-In'], true) ? $input['source'] : 'Online';
        $ticketItems = $input['tickets'] ?? [];
        $glovesQty   = (int) ($input['gloves_qty'] ?? 0);
        $socksQty    = (int) ($input['socks_qty'] ?? 0);
        $actorId     = isset($input['actor_db_id']) ? (int) $input['actor_db_id'] : null;
        $userId      = isset($input['user_db_id']) ? (int) $input['user_db_id'] : null;
        $customer    = trim((string) ($input['customer_name'] ?? ''));

        if ($customer === '') {
            $customer = 'Pengunjung Walk-In';
        }
        if (! self::isValidDate($tanggal) || $tanggal < date('Y-m-d')) {
            return ['ok' => false, 'error' => 'Tanggal kunjungan tidak valid atau sudah lewat.'];
        }
        if ($glovesQty < 0 || $glovesQty > 20 || $socksQty < 0 || $socksQty > 20) {
            return ['ok' => false, 'error' => 'Jumlah aksesoris harus antara 0 dan 20.'];
        }
        $qty = count($ticketItems);
        if ($qty < 1 || $qty > 10) {
            return ['ok' => false, 'error' => 'Jumlah tiket harus antara 1 dan 10 per transaksi.'];
        }

        $sessionDef = $db->table('skating_sessions')
            ->where('session_code', $sessionCode)
            ->where('is_active', 1)
            ->get()->getRowArray();
        if (! $sessionDef) {
            return ['ok' => false, 'error' => 'Sesi tidak ditemukan atau sedang tidak aktif.'];
        }

        // Ensure date-scoped slot row exists before transaction lock
        ArenaRepository::getSessionsForDate($tanggal);

        $now       = date('Y-m-d H:i:s');
        $dateTag   = date('Ymd', strtotime($tanggal));
        $expiresAt = $source === 'Online'
            ? date('Y-m-d H:i:s', time() + (self::RESERVATION_TTL_MINUTES * 60))
            : date('Y-m-d H:i:s', time() + (self::RESERVATION_TTL_MINUTES * 60));

        $db->transBegin();
        try {
            // 1. Lock session slot
            $slot = $db->query(
                'SELECT * FROM session_slots WHERE skating_session_id = ? AND slot_date = ? FOR UPDATE',
                [(int) $sessionDef['id'], $tanggal]
            )->getRowArray();

            if (! $slot) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Slot sesi tidak ditemukan.'];
            }
            if ($slot['status'] === 'Sesi telah Selesai' || $slot['status'] === 'Penuh') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Sesi yang dipilih sudah penuh atau telah selesai.'];
            }
            if (((int) $slot['quota'] - (int) $slot['filled']) < $qty) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Sisa kuota sesi tidak mencukupi untuk ' . $qty . ' tiket.'];
            }

            // 2. Authoritative ticket price from DB
            $priceInfo      = ArenaRepository::getTicketPriceForDate($tanggal);
            $ticketUnit     = (int) $priceInfo['price'];
            $ticketTotal    = $qty * $ticketUnit;

            // Aggregate per-ticket selections to validate & lock deterministically
            $shoeDemand   = []; // size => count
            $aidDemand    = []; // aid_code => count
            $lockerDemand = []; // locker_code => count
            $normalized   = [];

            foreach ($ticketItems as $idx => $item) {
                $unknown = ! empty($item['unknown_shoe_size']);
                $size    = $unknown ? 'Ukur di skate rental' : trim((string) ($item['shoe_size'] ?? ''));
                if (! $unknown && $size === '') {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Ukuran sepatu tiket #' . ($idx + 1) . ' wajib dipilih.'];
                }
                if (! $unknown) {
                    $shoeDemand[$size] = ($shoeDemand[$size] ?? 0) + 1;
                }

                $aidCode = trim((string) ($item['aid_code'] ?? 'none'));
                if ($aidCode !== '' && $aidCode !== 'none') {
                    $aidDemand[$aidCode] = ($aidDemand[$aidCode] ?? 0) + 1;
                } else {
                    $aidCode = 'none';
                }

                $lockerCode = trim((string) ($item['locker_code'] ?? 'none'));
                if ($lockerCode !== '' && $lockerCode !== 'none') {
                    $lockerDemand[$lockerCode] = ($lockerDemand[$lockerCode] ?? 0) + 1;
                } else {
                    $lockerCode = 'none';
                }

                $normalized[] = [
                    'shoe_size'   => $size,
                    'aid_code'    => $aidCode,
                    'locker_code' => $lockerCode,
                ];
            }

            ksort($shoeDemand);
            ksort($aidDemand);
            ksort($lockerDemand);

            // 3. Lock & reserve shoes
            $lockedShoes = [];
            foreach ($shoeDemand as $size => $need) {
                $sh = $db->query('SELECT * FROM shoes WHERE size = ? FOR UPDATE', [$size])->getRowArray();
                if (! $sh) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Ukuran sepatu ' . $size . ' tidak tersedia dalam inventaris.'];
                }
                $avail = (int) $sh['total_stock'] - (int) $sh['borrowed_count'] - (int) $sh['reserved_count'];
                if ($avail < $need) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok sepatu ukuran ' . $size . ' tidak mencukupi (sisa ' . max(0, $avail) . ' pasang).'];
                }
                $newReserved = (int) $sh['reserved_count'] + $need;
                $newStatus   = ((int) $sh['total_stock'] - (int) $sh['borrowed_count'] - $newReserved) > 0 ? 'Tersedia' : 'Habis';
                $db->table('shoes')->where('id', (int) $sh['id'])->update([
                    'reserved_count'      => $newReserved,
                    'availability_status' => $newStatus,
                    'updated_at'          => $now,
                ]);
                $lockedShoes[$size] = $sh;
            }

            // 4. Lock & allocate skating aids
            $aidRows  = [];
            $aidTotal = 0;
            foreach ($aidDemand as $aidCode => $need) {
                $aid = $db->query('SELECT * FROM skating_aids WHERE aid_code = ? FOR UPDATE', [$aidCode])->getRowArray();
                if (! $aid || $aid['availability_status'] === 'Nonaktif') {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Alat bantu ' . $aidCode . ' tidak valid atau tidak aktif.'];
                }
                $avail = (int) $aid['stock'] - (int) $aid['allocated_count'];
                if ($avail < $need) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok ' . $aid['name'] . ' tidak mencukupi (sisa ' . max(0, $avail) . ' unit).'];
                }
                $newAlloc = (int) $aid['allocated_count'] + $need;
                $db->table('skating_aids')->where('id', (int) $aid['id'])->update([
                    'allocated_count'     => $newAlloc,
                    'availability_status' => ($newAlloc >= (int) $aid['stock']) ? 'Habis' : 'Tersedia',
                    'updated_at'          => $now,
                ]);
                $aidRows[$aidCode] = $aid;
                $aidTotal += $need * (int) $aid['price'];
            }

            // 5. Lock & allocate lockers
            $lockerRows  = [];
            $lockerTotal = 0;
            foreach ($lockerDemand as $lockerCode => $need) {
                $lkr = $db->query('SELECT * FROM lockers WHERE locker_code = ? FOR UPDATE', [$lockerCode])->getRowArray();
                if (! $lkr || $lkr['availability_status'] === 'Nonaktif') {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Loker ' . $lockerCode . ' tidak valid atau tidak aktif.'];
                }
                $avail = (int) $lkr['stock'] - (int) $lkr['allocated_count'];
                if ($avail < $need) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok ' . $lkr['name'] . ' tidak mencukupi (sisa ' . max(0, $avail) . ' unit).'];
                }
                $newAlloc = (int) $lkr['allocated_count'] + $need;
                $db->table('lockers')->where('id', (int) $lkr['id'])->update([
                    'allocated_count'     => $newAlloc,
                    'availability_status' => ($newAlloc >= (int) $lkr['stock']) ? 'Habis' : 'Tersedia',
                    'updated_at'          => $now,
                ]);
                $lockerRows[$lockerCode] = $lkr;
                $lockerTotal += $need * (int) $lkr['price'];
            }

            // 6. Lock & deduct consumable accessories (strictly from DB)
            $accToInsert = [];
            $accTotal    = 0;
            foreach (['ACC-1' => $glovesQty, 'ACC-2' => $socksQty] as $accCode => $need) {
                if ($need <= 0) {
                    continue;
                }
                $acc = $db->query('SELECT * FROM accessories WHERE accessory_code = ? FOR UPDATE', [$accCode])->getRowArray();
                if (! $acc || (int) $acc['is_active'] !== 1) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Aksesoris ' . $accCode . ' tidak aktif atau tidak tersedia.'];
                }
                if ((int) $acc['stock'] < $need) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok ' . $acc['name'] . ' tidak mencukupi (sisa ' . (int) $acc['stock'] . ' pasang).'];
                }
                $db->table('accessories')->where('id', (int) $acc['id'])->update([
                    'stock'      => (int) $acc['stock'] - $need,
                    'updated_at' => $now,
                ]);
                $sub = $need * (int) $acc['price'];
                $accTotal += $sub;
                $accToInsert[] = [
                    'accessory_id' => (int) $acc['id'],
                    'qty'          => $need,
                    'unit_price'   => (int) $acc['price'],
                    'subtotal'     => $sub,
                ];
            }

            $totalAmount = $ticketTotal + $aidTotal + $lockerTotal + $accTotal;

            // 7. Reserve session quota
            $newFilled = (int) $slot['filled'] + $qty;
            $newStatus = self::computeSlotStatus($newFilled, (int) $slot['quota'], $slot['status']);
            $db->table('session_slots')->where('id', (int) $slot['id'])->update([
                'filled'     => $newFilled,
                'status'     => $newStatus,
                'updated_at' => $now,
            ]);

            // 8. Generate collision-safe codes & insert order
            $orderCode   = self::nextCode('ORD', $dateTag);
            $paymentCode = self::nextCode('PAY', $dateTag);

            $db->table('orders')->insert([
                'order_code'            => $orderCode,
                'user_id'               => $userId,
                'customer_name'         => $customer,
                'source'                => $source,
                'order_date'            => $tanggal,
                'shift'                 => $sessionDef['shift'],
                'total_amount'          => $totalAmount,
                'status'                => 'Pending',
                'expires_at'            => $expiresAt,
                'quota_reserved_at'     => $now,
                'inventory_deducted_at' => $now,
                'created_by'            => $actorId,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
            $orderId = (int) $db->insertID();

            // 9. Create 1 normalized order_detail + 1 ticket + per-ticket aid/locker per visitor!
            foreach ($normalized as $tItem) {
                $db->table('order_details')->insert([
                    'order_id'            => $orderId,
                    'skating_session_id'  => (int) $sessionDef['id'],
                    'session_slot_id'     => (int) $slot['id'],
                    'ticket_price_id'     => (int) $priceInfo['id'],
                    'ticket_category'     => $priceInfo['category'],
                    'qty'                 => 1,
                    'unit_price'          => $ticketUnit,
                    'subtotal'            => $ticketUnit,
                    'requested_shoe_size' => $tItem['shoe_size'],
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
                $detailId = (int) $db->insertID();

                $ticketCode = self::nextCode('TKT', $dateTag);
                $db->table('tickets')->insert([
                    'ticket_code'     => $ticketCode,
                    'order_detail_id' => $detailId,
                    'qr_token'        => bin2hex(random_bytes(16)),
                    'status'          => 'Belum Terbit',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                if ($tItem['aid_code'] !== 'none') {
                    $aid = $aidRows[$tItem['aid_code']];
                    $db->table('order_services')->insert([
                        'order_id'        => $orderId,
                        'order_detail_id' => $detailId,
                        'skating_aid_id'  => (int) $aid['id'],
                        'qty'             => 1,
                        'unit_price'      => (int) $aid['price'],
                        'subtotal'        => (int) $aid['price'],
                        'status'          => 'Dipesan',
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }

                if ($tItem['locker_code'] !== 'none') {
                    $lkr = $lockerRows[$tItem['locker_code']];
                    $db->table('locker_rentals')->insert([
                        'order_id'        => $orderId,
                        'order_detail_id' => $detailId,
                        'locker_id'       => (int) $lkr['id'],
                        'qty'             => 1,
                        'unit_price'      => (int) $lkr['price'],
                        'subtotal'        => (int) $lkr['price'],
                        'status'          => 'Dipesan',
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }
            }

            foreach ($accToInsert as $ac) {
                $db->table('order_accessories')->insert([
                    'order_id'     => $orderId,
                    'accessory_id' => $ac['accessory_id'],
                    'qty'          => $ac['qty'],
                    'unit_price'   => $ac['unit_price'],
                    'subtotal'     => $ac['subtotal'],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            $db->table('payments')->insert([
                'payment_code' => $paymentCode,
                'order_id'     => $orderId,
                'method'       => 'Belum dipilih',
                'amount'       => $totalAmount,
                'status'       => 'Menunggu Pembayaran',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $db->transCommit();

            AuditLogModel::record($actorId, 'create_order', 'order', $orderCode, [
                'source'  => $source,
                'qty'     => $qty,
                'total'   => $totalAmount,
                'tanggal' => $tanggal,
                'session' => $sessionCode,
            ]);

            return [
                'ok'           => true,
                'order_code'   => $orderCode,
                'order_db_id'  => $orderId,
                'total_amount' => $totalAmount,
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'ArenaService::createOrder failed: {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat menyimpan transaksi. Semua perubahan dibatalkan.'];
        }
    }

    /**
     * Atomically and idempotently release quota & unconsumed inventory for an unpaid/failed/cancelled/expired order.
     * NEVER releases a Lunas order or an order containing a used ticket.
     */
    public static function releaseOrderResources(int $orderDbId, string $targetStatus, ?int $actorId = null, string $reason = 'cancelled'): array
    {
        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderDbId])->getRowArray();
            if (! $order) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Pesanan tidak ditemukan.'];
            }
            if ($order['status'] === 'Lunas') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Pesanan yang sudah Lunas tidak dapat dibatalkan atau dilepaskan.'];
            }

            $usedTkt = $db->query(
                "SELECT COUNT(*) AS cnt FROM tickets t JOIN order_details od ON od.id = t.order_detail_id WHERE od.order_id = ? AND t.status = 'Sudah Digunakan'",
                [$orderDbId]
            )->getRowArray();
            if ((int) ($usedTkt['cnt'] ?? 0) > 0) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Tiket pada pesanan ini sudah digunakan.'];
            }

            $releasedQuota     = false;
            $restoredInventory = false;
            $details = $db->table('order_details')->where('order_id', $orderDbId)->get()->getResultArray();

            // Release session quota ONCE
            if ($order['quota_reserved_at'] !== null && $order['quota_released_at'] === null) {
                $slotQty = [];
                foreach ($details as $d) {
                    if ($d['session_slot_id']) {
                        $sid = (int) $d['session_slot_id'];
                        $slotQty[$sid] = ($slotQty[$sid] ?? 0) + (int) $d['qty'];
                    }
                }
                ksort($slotQty);
                foreach ($slotQty as $slotId => $qty) {
                    $slot = $db->query('SELECT * FROM session_slots WHERE id = ? FOR UPDATE', [$slotId])->getRowArray();
                    if ($slot) {
                        $newFilled = max(0, (int) $slot['filled'] - $qty);
                        $newStatus = self::computeSlotStatus($newFilled, (int) $slot['quota'], $slot['status']);
                        $db->table('session_slots')->where('id', $slotId)->update([
                            'filled'     => $newFilled,
                            'status'     => $newStatus,
                            'updated_at' => $now,
                        ]);
                    }
                }
                $releasedQuota = true;
            }

            // Restore unconsumed inventory ONCE
            if ($order['inventory_deducted_at'] !== null && $order['inventory_restored_at'] === null) {
                // Shoes reserved_count
                $shoeRel = [];
                foreach ($details as $d) {
                    $sz = $d['requested_shoe_size'];
                    if ($sz && $sz !== 'Ukur di skate rental') {
                        $shoeRel[$sz] = ($shoeRel[$sz] ?? 0) + (int) $d['qty'];
                    }
                }
                ksort($shoeRel);
                foreach ($shoeRel as $sz => $qty) {
                    $sh = $db->query('SELECT * FROM shoes WHERE size = ? FOR UPDATE', [$sz])->getRowArray();
                    if ($sh) {
                        $newRes = max(0, (int) $sh['reserved_count'] - $qty);
                        $avail  = (int) $sh['total_stock'] - (int) $sh['borrowed_count'] - $newRes;
                        $db->table('shoes')->where('id', (int) $sh['id'])->update([
                            'reserved_count'      => $newRes,
                            'availability_status' => $avail > 0 ? 'Tersedia' : 'Habis',
                            'updated_at'          => $now,
                        ]);
                    }
                }

                // Skating aids allocated_count
                $services = $db->table('order_services')->where('order_id', $orderDbId)->where('status', 'Dipesan')->get()->getResultArray();
                foreach ($services as $sv) {
                    $aid = $db->query('SELECT * FROM skating_aids WHERE id = ? FOR UPDATE', [(int) $sv['skating_aid_id']])->getRowArray();
                    if ($aid) {
                        $newAlloc = max(0, (int) $aid['allocated_count'] - (int) $sv['qty']);
                        $db->table('skating_aids')->where('id', (int) $aid['id'])->update([
                            'allocated_count'     => $newAlloc,
                            'availability_status' => ($aid['availability_status'] === 'Nonaktif') ? 'Nonaktif' : (($newAlloc < (int) $aid['stock']) ? 'Tersedia' : 'Habis'),
                            'updated_at'          => $now,
                        ]);
                    }
                    $db->table('order_services')->where('id', (int) $sv['id'])->update(['status' => 'Dibatalkan', 'updated_at' => $now]);
                }

                // Lockers allocated_count
                $lockers = $db->table('locker_rentals')->where('order_id', $orderDbId)->where('status', 'Dipesan')->get()->getResultArray();
                foreach ($lockers as $lr) {
                    $lkr = $db->query('SELECT * FROM lockers WHERE id = ? FOR UPDATE', [(int) $lr['locker_id']])->getRowArray();
                    if ($lkr) {
                        $newAlloc = max(0, (int) $lkr['allocated_count'] - (int) $lr['qty']);
                        $db->table('lockers')->where('id', (int) $lkr['id'])->update([
                            'allocated_count'     => $newAlloc,
                            'availability_status' => ($lkr['availability_status'] === 'Nonaktif') ? 'Nonaktif' : (($newAlloc < (int) $lkr['stock']) ? 'Tersedia' : 'Habis'),
                            'updated_at'          => $now,
                        ]);
                    }
                    $db->table('locker_rentals')->where('id', (int) $lr['id'])->update(['status' => 'Dibatalkan', 'updated_at' => $now]);
                }

                // Consumable accessories restored ONLY because order was NEVER Lunas!
                $accs = $db->table('order_accessories')->where('order_id', $orderDbId)->get()->getResultArray();
                foreach ($accs as $ac) {
                    $aRow = $db->query('SELECT * FROM accessories WHERE id = ? FOR UPDATE', [(int) $ac['accessory_id']])->getRowArray();
                    if ($aRow) {
                        $db->table('accessories')->where('id', (int) $aRow['id'])->update([
                            'stock'      => (int) $aRow['stock'] + (int) $ac['qty'],
                            'updated_at' => $now,
                        ]);
                    }
                }

                $restoredInventory = true;
            }

            $detailIds = array_column($details, 'id');
            if (! empty($detailIds)) {
                $db->table('tickets')->whereIn('order_detail_id', $detailIds)->update([
                    'status'     => 'Dibatalkan',
                    'updated_at' => $now,
                ]);
            }

            $updates = [
                'status'     => in_array($targetStatus, ['Gagal', 'Dibatalkan'], true) ? $targetStatus : 'Dibatalkan',
                'updated_at' => $now,
            ];
            if ($releasedQuota) {
                $updates['quota_released_at'] = $now;
            }
            if ($restoredInventory) {
                $updates['inventory_restored_at'] = $now;
            }
            if ($targetStatus === 'Dibatalkan') {
                $updates['cancelled_at'] = $now;
                $updates['cancelled_by'] = $actorId;
            }

            $db->table('orders')->where('id', $orderDbId)->update($updates);
            $db->transCommit();

            if ($releasedQuota || $restoredInventory) {
                AuditLogModel::record($actorId, 'release_order_' . $reason, 'order', $order['order_code'], [
                    'quota_released'     => $releasedQuota,
                    'inventory_restored' => $restoredInventory,
                    'new_status'         => $updates['status'],
                ]);
            }

            return ['ok' => true, 'quota_released' => $releasedQuota, 'inventory_restored' => $restoredInventory];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'releaseOrderResources failed: {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal melepaskan reservasi pesanan.'];
        }
    }

    /**
     * Re-reserve quota & inventory safely when retrying payment on a previously released/failed order.
     */
    private static function reReserveInTransaction(array $order, string $now): array
    {
        $db      = ArenaRepository::db();
        $details = $db->table('order_details')->where('order_id', (int) $order['id'])->get()->getResultArray();

        if ($order['quota_released_at'] !== null) {
            $slotQty = [];
            foreach ($details as $d) {
                if ($d['session_slot_id']) {
                    $sid = (int) $d['session_slot_id'];
                    $slotQty[$sid] = ($slotQty[$sid] ?? 0) + (int) $d['qty'];
                }
            }
            ksort($slotQty);
            foreach ($slotQty as $slotId => $qty) {
                $slot = $db->query('SELECT * FROM session_slots WHERE id = ? FOR UPDATE', [$slotId])->getRowArray();
                if (! $slot || $slot['status'] === 'Sesi telah Selesai' || ((int) $slot['quota'] - (int) $slot['filled']) < $qty) {
                    return ['ok' => false, 'error' => 'Kuota sesi tidak lagi mencukupi untuk mengaktifkan ulang pesanan ini.'];
                }
                $newFilled = (int) $slot['filled'] + $qty;
                $db->table('session_slots')->where('id', $slotId)->update([
                    'filled'     => $newFilled,
                    'status'     => self::computeSlotStatus($newFilled, (int) $slot['quota'], $slot['status']),
                    'updated_at' => $now,
                ]);
            }
        }

        if ($order['inventory_restored_at'] !== null) {
            $shoeNeed = [];
            foreach ($details as $d) {
                $sz = $d['requested_shoe_size'];
                if ($sz && $sz !== 'Ukur di skate rental') {
                    $shoeNeed[$sz] = ($shoeNeed[$sz] ?? 0) + (int) $d['qty'];
                }
            }
            foreach ($shoeNeed as $sz => $need) {
                $sh = $db->query('SELECT * FROM shoes WHERE size = ? FOR UPDATE', [$sz])->getRowArray();
                $avail = $sh ? ((int) $sh['total_stock'] - (int) $sh['borrowed_count'] - (int) $sh['reserved_count']) : 0;
                if (! $sh || $avail < $need) {
                    return ['ok' => false, 'error' => 'Stok sepatu ukuran ' . $sz . ' tidak mencukupi untuk mengaktifkan ulang pesanan.'];
                }
                $newRes = (int) $sh['reserved_count'] + $need;
                $db->table('shoes')->where('id', (int) $sh['id'])->update([
                    'reserved_count'      => $newRes,
                    'availability_status' => ((int) $sh['total_stock'] - (int) $sh['borrowed_count'] - $newRes) > 0 ? 'Tersedia' : 'Habis',
                    'updated_at'          => $now,
                ]);
            }

            $services = $db->table('order_services')->where('order_id', (int) $order['id'])->get()->getResultArray();
            foreach ($services as $sv) {
                $aid = $db->query('SELECT * FROM skating_aids WHERE id = ? FOR UPDATE', [(int) $sv['skating_aid_id']])->getRowArray();
                if (! $aid || ((int) $aid['stock'] - (int) $aid['allocated_count']) < (int) $sv['qty']) {
                    return ['ok' => false, 'error' => 'Stok alat bantu tidak mencukupi untuk mengaktifkan ulang pesanan.'];
                }
                $newAlloc = (int) $aid['allocated_count'] + (int) $sv['qty'];
                $db->table('skating_aids')->where('id', (int) $aid['id'])->update([
                    'allocated_count'     => $newAlloc,
                    'availability_status' => ($newAlloc >= (int) $aid['stock']) ? 'Habis' : 'Tersedia',
                    'updated_at'          => $now,
                ]);
                $db->table('order_services')->where('id', (int) $sv['id'])->update(['status' => 'Dipesan', 'updated_at' => $now]);
            }

            $lockers = $db->table('locker_rentals')->where('order_id', (int) $order['id'])->get()->getResultArray();
            foreach ($lockers as $lr) {
                $lkr = $db->query('SELECT * FROM lockers WHERE id = ? FOR UPDATE', [(int) $lr['locker_id']])->getRowArray();
                if (! $lkr || ((int) $lkr['stock'] - (int) $lkr['allocated_count']) < (int) $lr['qty']) {
                    return ['ok' => false, 'error' => 'Stok loker tidak mencukupi untuk mengaktifkan ulang pesanan.'];
                }
                $newAlloc = (int) $lkr['allocated_count'] + (int) $lr['qty'];
                $db->table('lockers')->where('id', (int) $lkr['id'])->update([
                    'allocated_count'     => $newAlloc,
                    'availability_status' => ($newAlloc >= (int) $lkr['stock']) ? 'Habis' : 'Tersedia',
                    'updated_at'          => $now,
                ]);
                $db->table('locker_rentals')->where('id', (int) $lr['id'])->update(['status' => 'Dipesan', 'updated_at' => $now]);
            }

            $accs = $db->table('order_accessories')->where('order_id', (int) $order['id'])->get()->getResultArray();
            foreach ($accs as $ac) {
                $aRow = $db->query('SELECT * FROM accessories WHERE id = ? FOR UPDATE', [(int) $ac['accessory_id']])->getRowArray();
                if (! $aRow || (int) $aRow['is_active'] !== 1 || (int) $aRow['stock'] < (int) $ac['qty']) {
                    return ['ok' => false, 'error' => 'Stok aksesoris tidak mencukupi untuk mengaktifkan ulang pesanan.'];
                }
                $db->table('accessories')->where('id', (int) $aRow['id'])->update([
                    'stock'      => (int) $aRow['stock'] - (int) $ac['qty'],
                    'updated_at' => $now,
                ]);
            }
        }

        $db->table('orders')->where('id', (int) $order['id'])->update([
            'quota_released_at'     => null,
            'inventory_restored_at' => null,
            'quota_reserved_at'     => $now,
            'inventory_deducted_at' => $now,
            'updated_at'            => $now,
        ]);

        return ['ok' => true];
    }

    /**
     * Customer payment retry (re-reserves released resources if needed).
     */
    public static function retryOrderPayment(int $orderDbId, string $method, int $actorId): array
    {
        if (! in_array($method, self::ALLOWED_PAYMENT_METHODS, true)) {
            return ['ok' => false, 'error' => 'Metode pembayaran tidak valid.'];
        }
        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderDbId])->getRowArray();
            if (! $order || $order['status'] === 'Lunas') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Pembayaran tidak dapat diulang.'];
            }
            if ($order['status'] === 'Dibatalkan') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Pesanan yang telah dibatalkan atau kedaluwarsa tidak dapat diulang.'];
            }

            if ($order['quota_released_at'] !== null || $order['inventory_restored_at'] !== null) {
                $rr = self::reReserveInTransaction($order, $now);
                if (! $rr['ok']) {
                    $db->transRollback();
                    return $rr;
                }
            }

            $detailIds = array_column($db->table('order_details')->select('id')->where('order_id', $orderDbId)->get()->getResultArray(), 'id');
            if (! empty($detailIds)) {
                $db->table('tickets')->whereIn('order_detail_id', $detailIds)->update(['status' => 'Belum Terbit', 'updated_at' => $now]);
            }

            $db->table('orders')->where('id', $orderDbId)->update([
                'status'     => 'Pending',
                'expires_at' => date('Y-m-d H:i:s', time() + (self::RESERVATION_TTL_MINUTES * 60)),
                'updated_at' => $now,
            ]);
            $pay = $db->table('payments')->where('order_id', $orderDbId)->orderBy('id', 'DESC')->get()->getRowArray();
            if ($pay) {
                $db->table('payments')->where('id', (int) $pay['id'])->update([
                    'method'     => $method,
                    'status'     => 'Menunggu Pembayaran',
                    'updated_at' => $now,
                ]);
            }
            $db->transCommit();
            AuditLogModel::record($actorId, 'retry_payment', 'order', $order['order_code'], ['method' => $method]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['ok' => false, 'error' => 'Gagal mengulang pembayaran.'];
        }
    }

    /**
     * Atomic Kasir payment confirmation or failure.
     * Enforces single confirmation (idempotent guard), state transitions, and quota/inventory release on failure.
     */
    public static function confirmOrderPayment(string $orderCode, string $status, int $kasirDbId, bool $requireMethod = false): array
    {
        if (! in_array($status, ['Lunas', 'Gagal'], true)) {
            return ['ok' => false, 'error' => 'Status konfirmasi tidak valid.'];
        }

        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');

        $orderProbe = $db->table('orders')->where('order_code', $orderCode)->get()->getRowArray();
        if (! $orderProbe) {
            return ['ok' => false, 'error' => 'Pesanan tidak ditemukan.'];
        }
        $orderDbId = (int) $orderProbe['id'];

        if ($status === 'Gagal') {
            $db->transBegin();
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderDbId])->getRowArray();
            if ($order['status'] === 'Lunas') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Transaksi yang sudah Lunas tidak dapat ditandai Gagal.'];
            }
            if ($order['status'] === 'Dibatalkan') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Transaksi yang sudah Dibatalkan tidak dapat diubah.'];
            }
            $pay = $db->query('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$orderDbId])->getRowArray();
            if ($pay && $pay['status'] === 'Gagal' && $order['quota_released_at'] !== null) {
                $db->transCommit();
                return ['ok' => true, 'idempotent' => true, 'status' => 'Gagal'];
            }
            if ($pay) {
                $db->table('payments')->where('id', (int) $pay['id'])->update([
                    'status'       => 'Gagal',
                    'confirmed_by' => $kasirDbId,
                    'updated_at'   => $now,
                ]);
            }
            $db->transCommit();
            $rel = self::releaseOrderResources($orderDbId, 'Gagal', $kasirDbId, 'payment_failed');
            AuditLogModel::record($kasirDbId, 'confirm_payment_failed', 'order', $orderCode);
            return ['ok' => true, 'status' => 'Gagal', 'released' => $rel['quota_released'] ?? false];
        }

        // Lunas confirmation
        $db->transBegin();
        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderDbId])->getRowArray();
            if ($order['status'] === 'Lunas') {
                $db->transRollback();
                return ['ok' => false, 'duplicate' => true, 'error' => 'Transaksi ' . $orderCode . ' sudah berstatus Lunas.'];
            }
            if ($order['status'] === 'Dibatalkan') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Transaksi yang sudah dibatalkan/kedaluwarsa tidak dapat dikonfirmasi Lunas.'];
            }

            $pay = $db->query('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$orderDbId])->getRowArray();
            if (! $pay) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Catatan pembayaran tidak ditemukan.'];
            }

            $method = $pay['method'];
            if ($requireMethod && ! in_array($method, self::ALLOWED_PAYMENT_METHODS, true)) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Pilih metode pembayaran terlebih dahulu sebelum konfirmasi.'];
            }
            if ($method === 'Belum dipilih') {
                $method = 'Cash';
            }

            if ($order['quota_released_at'] !== null || $order['inventory_restored_at'] !== null) {
                $rr = self::reReserveInTransaction($order, $now);
                if (! $rr['ok']) {
                    $db->transRollback();
                    return $rr;
                }
            }

            $db->table('payments')->where('id', (int) $pay['id'])->update([
                'method'       => $method,
                'status'       => 'Lunas',
                'paid_at'      => $now,
                'confirmed_by' => $kasirDbId,
                'updated_at'   => $now,
            ]);
            $db->table('orders')->where('id', $orderDbId)->update([
                'status'     => 'Lunas',
                'expires_at' => null,
                'updated_at' => $now,
            ]);

            $detailIds = array_column($db->table('order_details')->select('id')->where('order_id', $orderDbId)->get()->getResultArray(), 'id');
            if (! empty($detailIds)) {
                $db->table('tickets')->whereIn('order_detail_id', $detailIds)->update([
                    'status'     => 'Aktif',
                    'issued_at'  => $now,
                    'updated_at' => $now,
                ]);
            }
            $db->table('order_services')->where('order_id', $orderDbId)->where('status', 'Dipesan')->update(['status' => 'Digunakan', 'updated_at' => $now]);
            $db->table('locker_rentals')->where('order_id', $orderDbId)->where('status', 'Dipesan')->update(['status' => 'Aktif', 'started_at' => $now, 'updated_at' => $now]);

            $db->transCommit();
            AuditLogModel::record($kasirDbId, 'confirm_payment_paid', 'order', $orderCode, ['method' => $method]);
            return ['ok' => true, 'status' => 'Lunas', 'method' => $method];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'confirmOrderPayment failed: {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal memproses konfirmasi pembayaran.'];
        }
    }

    /**
     * Expire unpaid reservations whose expires_at timestamp has passed.
     */
    public static function expirePendingOrders(): int
    {
        $db   = ArenaRepository::db();
        $now  = date('Y-m-d H:i:s');
        $rows = $db->table('orders')
            ->select('id')
            ->where('status', 'Pending')
            ->where('expires_at IS NOT NULL', null, false)
            ->where('expires_at <', $now)
            ->get()->getResultArray();

        $expired = 0;
        foreach ($rows as $r) {
            $res = self::releaseOrderResources((int) $r['id'], 'Dibatalkan', null, 'expired');
            if ($res['ok'] && ($res['quota_released'] || $res['inventory_restored'])) {
                $expired++;
            }
        }
        return $expired;
    }

    /**
     * Atomic QR token or ticket code validation (prevents concurrent double redemption).
     */
    public static function validateTicket(string $inputCode, int $operatorId): array
    {
        $db      = ArenaRepository::db();
        $trimmed = trim($inputCode);
        if ($trimmed === '') {
            return ['valid' => false, 'ticket_code' => '-', 'session' => '-', 'customer' => '-', 'message' => 'Masukkan atau pindai kode/token E-Ticket terlebih dahulu.'];
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $ticket = $db->query(
                'SELECT * FROM tickets WHERE qr_token = ? OR ticket_code = ? FOR UPDATE',
                [strtolower($trimmed), strtoupper($trimmed)]
            )->getRowArray();

            if (! $ticket) {
                $db->transRollback();
                return ['valid' => false, 'ticket_code' => $trimmed, 'session' => '-', 'customer' => '-', 'message' => 'Tidak Ditemukan • E-Ticket atau token QR tidak terdaftar dalam sistem.'];
            }

            $detail = $db->table('order_details od')
                ->select('od.*, o.id AS order_db_id, o.order_code, o.customer_name, o.status AS order_status, o.order_date, s.name AS session_name, s.time_label')
                ->join('orders o', 'o.id = od.order_id')
                ->join('skating_sessions s', 's.id = od.skating_session_id')
                ->where('od.id', (int) $ticket['order_detail_id'])
                ->get()->getRowArray();

            $sessionLabel = $detail ? ($detail['session_name'] . ' (' . $detail['time_label'] . ')') : '-';
            $customerName = $detail['customer_name'] ?? '-';

            if (! $detail || $detail['order_status'] === 'Dibatalkan' || $ticket['status'] === 'Dibatalkan') {
                $db->transRollback();
                return ['valid' => false, 'ticket_code' => $ticket['ticket_code'], 'session' => $sessionLabel, 'customer' => $customerName, 'message' => 'Tidak Valid • Tiket atau pesanan telah dibatalkan.'];
            }

            $payment = $db->table('payments')->where('order_id', (int) $detail['order_db_id'])->orderBy('id', 'DESC')->get()->getRowArray();
            if (! $payment || $payment['status'] !== 'Lunas' || $detail['order_status'] !== 'Lunas') {
                $db->transRollback();
                return ['valid' => false, 'ticket_code' => $ticket['ticket_code'], 'session' => $sessionLabel, 'customer' => $customerName, 'message' => 'Tidak Valid • Pembayaran belum lunas.'];
            }

            if ($ticket['status'] === 'Sudah Digunakan') {
                $db->transRollback();
                return ['valid' => false, 'ticket_code' => $ticket['ticket_code'], 'session' => $sessionLabel, 'customer' => $customerName, 'message' => 'Sudah Digunakan • Tiket telah divalidasi pada ' . ArenaRepository::formatTimeWib($ticket['validated_at'])];
            }

            $db->table('tickets')->where('id', (int) $ticket['id'])->update([
                'status'       => 'Sudah Digunakan',
                'validated_at' => $now,
                'validated_by' => $operatorId,
                'updated_at'   => $now,
            ]);
            $db->transCommit();

            AuditLogModel::record($operatorId, 'validate_ticket', 'ticket', $ticket['ticket_code'], ['order' => $detail['order_code']]);

            return [
                'valid'       => true,
                'ticket_id'   => (int) $ticket['id'],
                'ticket_code' => $ticket['ticket_code'],
                'order_code'  => $detail['order_code'],
                'session'     => $sessionLabel,
                'customer'    => $customerName,
                'shoe_size'   => $detail['requested_shoe_size'] ?? '39',
                'message'     => 'Valid • Tiket berhasil divalidasi (' . ArenaRepository::formatTimeWib($now) . ').',
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'validateTicket failed: {msg}', ['msg' => $e->getMessage()]);
            return ['valid' => false, 'ticket_code' => $trimmed, 'session' => '-', 'customer' => '-', 'message' => 'Terjadi kesalahan saat memvalidasi tiket.'];
        }
    }

    /**
     * Atomic shoe borrow linked to optional ticket_code / ticket_id.
     * Converts reserved_count -> borrowed_count if matching an unborrowed ticket reservation!
     */
    public static function borrowShoe(string $customerInfo, string $shoeSize, string $shoeCode, ?string $ticketCode, int $operatorId): array
    {
        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $ticketId = null;
            $convertReserved = false;

            if ($ticketCode !== null && trim($ticketCode) !== '') {
                $tRow = $db->table('tickets t')
                    ->select('t.*, od.order_id, od.requested_shoe_size, o.status AS order_status')
                    ->join('order_details od', 'od.id = t.order_detail_id')
                    ->join('orders o', 'o.id = od.order_id')
                    ->where('t.ticket_code', strtoupper(trim($ticketCode)))
                    ->get()->getRowArray();

                if (! $tRow || $tRow['order_status'] !== 'Lunas' || in_array($tRow['status'], ['Belum Terbit', 'Dibatalkan'], true)) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Tiket tidak valid atau belum lunas untuk peminjaman sepatu.'];
                }

                $ticketId = (int) $tRow['id'];
                $existingActive = $db->table('shoe_rentals')->where('ticket_id', $ticketId)->where('status', 'Sedang Dipinjam')->get()->getRowArray();
                if ($existingActive) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Tiket ' . $tRow['ticket_code'] . ' sudah memiliki peminjaman sepatu aktif (' . $existingActive['rental_code'] . ').'];
                }

                if ($tRow['requested_shoe_size'] === $shoeSize) {
                    $convertReserved = true;
                }
            }

            $shoe = $db->query('SELECT * FROM shoes WHERE size = ? FOR UPDATE', [$shoeSize])->getRowArray();
            if (! $shoe) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Ukuran sepatu tidak terdaftar dalam inventaris.'];
            }

            $newBorrowed = (int) $shoe['borrowed_count'] + 1;
            $newReserved = (int) $shoe['reserved_count'];

            if ($convertReserved && $newReserved > 0) {
                $newReserved--;
                if ($newBorrowed + $newReserved > (int) $shoe['total_stock']) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok sepatu ukuran ' . $shoeSize . ' sedang habis.'];
                }
            } else {
                $avail = (int) $shoe['total_stock'] - (int) $shoe['borrowed_count'] - (int) $shoe['reserved_count'];
                if ($avail <= 0) {
                    $db->transRollback();
                    return ['ok' => false, 'error' => 'Stok sepatu ukuran ' . $shoeSize . ' sedang habis.'];
                }
            }

            $availAfter = (int) $shoe['total_stock'] - $newBorrowed - $newReserved;
            $db->table('shoes')->where('id', (int) $shoe['id'])->update([
                'borrowed_count'      => $newBorrowed,
                'reserved_count'      => $newReserved,
                'availability_status' => $availAfter > 0 ? 'Tersedia' : 'Habis',
                'updated_at'          => $now,
            ]);

            $rntCode  = self::nextCode('RNT');
            $unitCode = $shoeCode !== '' ? $shoeCode : ('SKT-' . $shoeSize . '-' . strtoupper(bin2hex(random_bytes(2))));

            $inserted = $db->table('shoe_rentals')->insert([
                'rental_code'    => $rntCode,
                'shoe_id'        => (int) $shoe['id'],
                'ticket_id'      => $ticketId,
                'operator_id'    => $operatorId,
                'customer_name'  => $customerInfo,
                'shoe_unit_code' => $unitCode,
                'borrowed_at'    => $now,
                'status'         => 'Sedang Dipinjam',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            if (! $inserted || $db->transStatus() === false) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Gagal mencatat peminjaman sepatu.'];
            }

            $db->transCommit();
            AuditLogModel::record($operatorId, 'shoe_borrow', 'shoe_rental', $rntCode, ['size' => $shoeSize, 'ticket_id' => $ticketId]);

            return ['ok' => true, 'rental_code' => $rntCode];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'borrowShoe failed: {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal mencatat peminjaman sepatu.'];
        }
    }

    /**
     * Atomic return closing an existing active rental row (prevents duplicate & fake returns).
     */
    public static function returnShoe(string $rentalCode, int $operatorId): array
    {
        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');

        $rentalCode = trim($rentalCode);
        if ($rentalCode === '') {
            return ['ok' => false, 'error' => 'Pilih data peminjaman aktif yang akan dikembalikan.'];
        }

        $db->transBegin();
        try {
            $rental = $db->query('SELECT * FROM shoe_rentals WHERE rental_code = ? FOR UPDATE', [$rentalCode])->getRowArray();
            if (! $rental) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Data peminjaman sepatu tidak ditemukan.'];
            }
            if ($rental['status'] !== 'Sedang Dipinjam') {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Peminjaman ' . $rentalCode . ' sudah dikembalikan sebelumnya.'];
            }

            $shoe = $db->query('SELECT * FROM shoes WHERE id = ? FOR UPDATE', [(int) $rental['shoe_id']])->getRowArray();
            if ($shoe) {
                $newBorrowed = max(0, (int) $shoe['borrowed_count'] - 1);
                $availAfter  = (int) $shoe['total_stock'] - $newBorrowed - (int) $shoe['reserved_count'];
                $db->table('shoes')->where('id', (int) $shoe['id'])->update([
                    'borrowed_count'      => $newBorrowed,
                    'availability_status' => $availAfter > 0 ? 'Tersedia' : 'Habis',
                    'updated_at'          => $now,
                ]);
            }

            $db->table('shoe_rentals')->where('id', (int) $rental['id'])->update([
                'returned_at' => $now,
                'status'      => 'Selesai Dikembalikan',
                'updated_at'  => $now,
            ]);

            $db->transCommit();
            AuditLogModel::record($operatorId, 'shoe_return', 'shoe_rental', $rentalCode, ['size' => $shoe['size'] ?? null]);

            return ['ok' => true, 'rental_code' => $rentalCode, 'size' => $shoe['size'] ?? ''];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'returnShoe failed: {msg}', ['msg' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal mencatat pengembalian sepatu.'];
        }
    }
}
