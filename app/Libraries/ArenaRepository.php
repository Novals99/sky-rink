<?php

namespace App\Libraries;

use App\Models\AccessoryModel;
use App\Models\LockerModel;
use App\Models\ShoeModel;
use App\Models\SkatingAidModel;
use App\Models\TicketPriceModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Unified MySQL/MariaDB repository backing all operational and reporting workflows.
 * Handles multi-ticket order projections (1 order -> N order_details -> N tickets)
 * and authoritative inventory availability calculations.
 */
class ArenaRepository
{
    public static function db(): BaseConnection
    {
        return Database::connect();
    }

    public static function roleHomeRoute(string $role): string
    {
        return match ($role) {
            'Customer'        => '/customer/jadwal',
            'Kasir'           => '/kasir/pembayaran',
            'Rink Operator'   => '/rink-operator/validasi',
            'SPV Operasional' => '/spv-operasional/rekap',
            'Manager'         => '/manager/jadwal',
            'Owner'           => '/owner/laporan',
            default           => '/login',
        };
    }

    public static function formatDateTime(?string $dt): string
    {
        if (! $dt) {
            return '-';
        }
        $ts = strtotime($dt);
        return $ts ? date('d M Y, H.i', $ts) : '-';
    }

    public static function formatTimeWib(?string $dt): string
    {
        if (! $dt) {
            return '-';
        }
        $ts = strtotime($dt);
        return $ts ? date('H:i', $ts) . ' WIB' : '-';
    }

    public static function getSessionsForDate(string $date): array
    {
        $db   = self::db();
        $now  = date('Y-m-d H:i:s');
        $defs = $db->table('skating_sessions')
            ->where('is_active', 1)
            ->orderBy('start_time', 'ASC')
            ->get()->getResultArray();

        $slots = $db->table('session_slots')
            ->where('slot_date', $date)
            ->get()->getResultArray();
        $slotBySession = [];
        foreach ($slots as $sl) {
            $slotBySession[(int) $sl['skating_session_id']] = $sl;
        }

        $result = [];
        foreach ($defs as $d) {
            $sid = (int) $d['id'];
            if (! isset($slotBySession[$sid])) {
                $db->table('session_slots')->ignore(true)->insert([
                    'skating_session_id' => $sid,
                    'slot_date'          => $date,
                    'quota'              => (int) $d['default_quota'],
                    'filled'             => 0,
                    'status'             => 'Tersedia',
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $slot = $db->table('session_slots')
                    ->where('skating_session_id', $sid)
                    ->where('slot_date', $date)
                    ->get()->getRowArray();
            } else {
                $slot = $slotBySession[$sid];
            }

            $result[] = [
                'id'         => $d['session_code'],
                'db_id'      => $sid,
                'slot_id'    => (int) $slot['id'],
                'slot_date'  => $date,
                'name'       => $d['name'],
                'time_label' => $d['time_label'],
                'start_time' => $d['start_time'],
                'end_time'   => $d['end_time'],
                'quota'      => (int) $slot['quota'],
                'filled'     => (int) $slot['filled'],
                'status'     => $slot['status'],
                'shift'      => $d['shift'],
            ];
        }

        return $result;
    }

    public static function getTicketPriceForDate(string $date): array
    {
        $ts        = strtotime($date) ?: time();
        $dayOfWeek = (int) date('N', $ts);
        $category  = ($dayOfWeek >= 6) ? 'Weekend' : 'Weekday';
        $row       = (new TicketPriceModel())->getActivePriceRow($category);

        return [
            'id'       => (int) ($row['id'] ?? 1),
            'category' => $category,
            'price'    => (int) ($row['price'] ?? ($category === 'Weekend' ? 160000 : 125000)),
        ];
    }

    public static function getActivePrices(): array
    {
        return (new TicketPriceModel())->getActivePrices();
    }

    /**
     * Authoritative inventory projection distinguishing:
     * - shoes: available = total_stock - borrowed_count - reserved_count
     * - skating_aids / lockers: available = stock - allocated_count
     * - accessories: consumable stock directly decremented on order
     */
    public static function getInventory(): array
    {
        $shoes = array_map(static function (array $r): array {
            $stock    = (int) $r['total_stock'];
            $borrowed = (int) $r['borrowed_count'];
            $reserved = (int) ($r['reserved_count'] ?? 0);
            return [
                'id'        => (int) $r['id'],
                'code'      => $r['shoe_code'],
                'size'      => $r['size'],
                'stock'     => $stock,
                'borrowed'  => $borrowed,
                'reserved'  => $reserved,
                'available' => max(0, $stock - $borrowed - $reserved),
                'status'    => $r['availability_status'],
            ];
        }, (new ShoeModel())->orderBy('size', 'ASC')->findAll());

        $aids = array_map(static function (array $r): array {
            $stock = (int) $r['stock'];
            $alloc = (int) ($r['allocated_count'] ?? 0);
            return [
                'id'        => $r['aid_code'],
                'db_id'     => (int) $r['id'],
                'name'      => $r['name'],
                'price'     => (int) $r['price'],
                'stock'     => $stock,
                'allocated' => $alloc,
                'available' => max(0, $stock - $alloc),
                'status'    => $r['availability_status'],
            ];
        }, (new SkatingAidModel())->orderBy('aid_code', 'ASC')->findAll());

        $lockers = array_map(static function (array $r): array {
            $stock = (int) $r['stock'];
            $alloc = (int) ($r['allocated_count'] ?? 0);
            return [
                'id'        => $r['locker_code'],
                'db_id'     => (int) $r['id'],
                'name'      => $r['name'],
                'price'     => (int) $r['price'],
                'stock'     => $stock,
                'allocated' => $alloc,
                'available' => max(0, $stock - $alloc),
                'status'    => $r['availability_status'],
            ];
        }, (new LockerModel())->orderBy('locker_code', 'ASC')->findAll());

        $accessories = array_map(static fn(array $r) => [
            'id'        => $r['accessory_code'],
            'db_id'     => (int) $r['id'],
            'name'      => $r['name'],
            'price'     => (int) $r['price'],
            'stock'     => (int) $r['stock'],
            'is_active' => (int) $r['is_active'],
        ], (new AccessoryModel())->where('is_active', 1)->orderBy('accessory_code', 'ASC')->findAll());

        return [
            'shoes'        => $shoes,
            'skating_aids' => $aids,
            'lockers'      => $lockers,
            'accessories'  => $accessories,
        ];
    }

    /**
     * Aggregated 1-row-per-order projection with batch-loaded per-ticket details.
     */
    public static function getOrders(?string $userCode = null, ?string $orderCode = null, bool $onlyPaid = false): array
    {
        $db = self::db();
        $builder = $db->table('orders o')
            ->select([
                'o.id AS order_db_id',
                'o.order_code AS order_id',
                'o.user_id AS user_db_id',
                'u.user_code AS user_id',
                'o.customer_name',
                'o.source',
                'o.order_date AS tanggal',
                'o.shift',
                'o.total_amount',
                'o.status AS order_status',
                'o.expires_at',
                'o.quota_released_at',
                'o.inventory_restored_at',
                'o.cancelled_at',
                'o.created_at',
                'p.id AS payment_db_id',
                'p.method AS payment_method',
                'p.status AS payment_status',
            ])
            ->join('users u', 'u.id = o.user_id', 'left')
            ->join('payments p', 'p.id = (SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1)', 'left', false);

        if ($userCode !== null) {
            $builder->where('u.user_code', $userCode);
        }
        if ($orderCode !== null) {
            $builder->where('o.order_code', $orderCode);
        }
        if ($onlyPaid) {
            $builder->where('p.status', 'Lunas');
        }

        $orders = $builder->orderBy('o.id', 'DESC')->get()->getResultArray();
        if (empty($orders)) {
            return [];
        }

        $orderIds = array_column($orders, 'order_db_id');

        // Batch-load order_details + tickets + sessions
        $detailRows = $db->table('order_details od')
            ->select([
                'od.id AS detail_db_id',
                'od.order_id',
                'od.qty',
                'od.ticket_category',
                'od.unit_price',
                'od.requested_shoe_size',
                's.session_code',
                's.name AS session_name',
                's.time_label AS session_time',
                't.id AS ticket_db_id',
                't.ticket_code',
                't.qr_token',
                't.status AS ticket_status',
                't.validated_at',
            ])
            ->join('skating_sessions s', 's.id = od.skating_session_id')
            ->join('tickets t', 't.order_detail_id = od.id', 'left')
            ->whereIn('od.order_id', $orderIds)
            ->orderBy('od.id', 'ASC')
            ->get()->getResultArray();

        // Batch-load order_services (per-detail or order-level)
        $aidRows = $db->table('order_services os')
            ->select('os.order_id, os.order_detail_id, sa.name')
            ->join('skating_aids sa', 'sa.id = os.skating_aid_id')
            ->whereIn('os.order_id', $orderIds)
            ->get()->getResultArray();
        $aidByDetail = [];
        $aidByOrder  = [];
        foreach ($aidRows as $ar) {
            if ($ar['order_detail_id']) {
                $aidByDetail[(int) $ar['order_detail_id']] = $ar['name'];
            }
            $aidByOrder[$ar['order_id']][] = $ar['name'];
        }

        // Batch-load locker_rentals (per-detail or order-level)
        $lkrRows = $db->table('locker_rentals lr')
            ->select('lr.order_id, lr.order_detail_id, l.name')
            ->join('lockers l', 'l.id = lr.locker_id')
            ->whereIn('lr.order_id', $orderIds)
            ->get()->getResultArray();
        $lkrByDetail = [];
        $lkrByOrder  = [];
        foreach ($lkrRows as $lr) {
            if ($lr['order_detail_id']) {
                $lkrByDetail[(int) $lr['order_detail_id']] = $lr['name'];
            }
            $lkrByOrder[$lr['order_id']][] = $lr['name'];
        }

        // Batch-load accessories
        $accRows = $db->table('order_accessories oa')
            ->select('oa.order_id, a.accessory_code, oa.qty')
            ->join('accessories a', 'a.id = oa.accessory_id')
            ->whereIn('oa.order_id', $orderIds)
            ->get()->getResultArray();
        $glovesMap = [];
        $socksMap  = [];
        foreach ($accRows as $ac) {
            if ($ac['accessory_code'] === 'ACC-1') {
                $glovesMap[$ac['order_id']] = (int) $ac['qty'];
            } elseif ($ac['accessory_code'] === 'ACC-2') {
                $socksMap[$ac['order_id']] = (int) $ac['qty'];
            }
        }

        $detailsByOrder = [];
        foreach ($detailRows as $dr) {
            $detailsByOrder[$dr['order_id']][] = $dr;
        }

        $out = [];
        foreach ($orders as $o) {
            $oid  = $o['order_db_id'];
            $dets = $detailsByOrder[$oid] ?? [];

            $totalQty   = 0;
            $sizes      = [];
            $ticketsOut = [];
            $firstDet   = $dets[0] ?? null;
            $anyUsed    = false;

            foreach ($dets as $d) {
                $totalQty += (int) $d['qty'];
                $sizes[]   = $d['requested_shoe_size'];
                if (($d['ticket_status'] ?? '') === 'Sudah Digunakan') {
                    $anyUsed = true;
                }
                if (! empty($d['ticket_code'])) {
                    $did = (int) $d['detail_db_id'];
                    $ticketsOut[] = [
                        'ticket_db_id'  => (int) $d['ticket_db_id'],
                        'ticket_code'   => $d['ticket_code'],
                        'qr_token'      => $d['qr_token'],
                        'shoe_size'     => $d['requested_shoe_size'],
                        'skating_aid'   => $aidByDetail[$did] ?? ($aidByOrder[$oid][0] ?? 'Tidak perlu'),
                        'locker'        => $lkrByDetail[$did] ?? ($lkrByOrder[$oid][0] ?? 'Tidak perlu'),
                        'status'        => $d['ticket_status'],
                        'validated_at'  => $d['validated_at'] ? self::formatTimeWib($d['validated_at']) : null,
                    ];
                }
            }

            $primaryTicket = $ticketsOut[0] ?? null;
            $aidSummary    = ! empty($aidByOrder[$oid]) ? implode(', ', $aidByOrder[$oid]) : 'Tidak perlu';
            $lkrSummary    = ! empty($lkrByOrder[$oid]) ? implode(', ', $lkrByOrder[$oid]) : 'Tidak perlu';

            $out[] = [
                'order_db_id'     => (int) $oid,
                'order_id'        => $o['order_id'],
                'detail_db_id'    => (int) ($firstDet['detail_db_id'] ?? 0),
                'payment_db_id'   => (int) ($o['payment_db_id'] ?? 0),
                'ticket_db_id'    => (int) ($primaryTicket['ticket_db_id'] ?? 0),
                'user_id'         => $o['user_id'] ?? null,
                'user_db_id'      => $o['user_db_id'] ? (int) $o['user_db_id'] : null,
                'customer_name'   => $o['customer_name'],
                'source'          => $o['source'],
                'tanggal'         => $o['tanggal'],
                'session_id'      => $firstDet['session_code'] ?? '',
                'session_label'   => $firstDet ? trim($firstDet['session_name'] . ' (' . $firstDet['session_time'] . ')') : '-',
                'qty'             => $totalQty,
                'ticket_category' => $firstDet['ticket_category'] ?? 'Weekday',
                'unit_price'      => (int) ($firstDet['unit_price'] ?? 0),
                'shoe_size'       => ! empty($sizes) ? implode(', ', array_unique($sizes)) : '39',
                'skating_aid'     => $aidSummary,
                'locker'          => $lkrSummary,
                'gloves_qty'      => $glovesMap[$oid] ?? 0,
                'socks_qty'       => $socksMap[$oid] ?? 0,
                'total_amount'    => (int) $o['total_amount'],
                'order_status'    => $o['order_status'],
                'expires_at'      => $o['expires_at'] ? self::formatTimeWib($o['expires_at']) : null,
                'payment_method'  => $o['payment_method'] ?? 'Belum dipilih',
                'payment_status'  => $o['payment_status'] ?? 'Menunggu Pembayaran',
                'ticket_code'     => $primaryTicket['ticket_code'] ?? '-',
                'qr_token'        => $primaryTicket['qr_token'] ?? '',
                'ticket_status'   => $anyUsed ? 'Sudah Digunakan' : ($primaryTicket['status'] ?? 'Belum Terbit'),
                'tickets'         => $ticketsOut,
                'validated_at'    => $primaryTicket['validated_at'] ?? null,
                'shift'           => $o['shift'],
                'created_at'      => self::formatTimeWib($o['created_at']),
            ];
        }

        return $out;
    }

    /**
     * Individual ticket list for Rink Operator validation queue.
     */
    public static function getPaidTickets(): array
    {
        $rows = self::db()->table('tickets t')
            ->select([
                't.id AS ticket_db_id',
                't.ticket_code',
                't.qr_token',
                't.status AS ticket_status',
                't.validated_at',
                'od.requested_shoe_size AS shoe_size',
                'o.order_code AS order_id',
                'o.customer_name',
                'o.order_date AS tanggal',
                's.name AS session_name',
                's.time_label AS session_time',
            ])
            ->join('order_details od', 'od.id = t.order_detail_id')
            ->join('orders o', 'o.id = od.order_id')
            ->join('skating_sessions s', 's.id = od.skating_session_id')
            ->where('o.status', 'Lunas')
            ->orderBy('t.id', 'DESC')
            ->get()->getResultArray();

        return array_map(static fn(array $r) => [
            'ticket_db_id'  => (int) $r['ticket_db_id'],
            'ticket_code'   => $r['ticket_code'],
            'qr_token'      => $r['qr_token'],
            'ticket_status' => $r['ticket_status'],
            'validated_at'  => $r['validated_at'] ? self::formatTimeWib($r['validated_at']) : null,
            'shoe_size'     => $r['shoe_size'],
            'order_id'      => $r['order_id'],
            'customer_name' => $r['customer_name'],
            'tanggal'       => $r['tanggal'],
            'session_label' => $r['session_name'] . ' (' . $r['session_time'] . ')',
        ], $rows);
    }

    /**
     * Single ticket lookup for Customer E-Ticket & Printable view (ownership verified by caller).
     */
    public static function getTicketByCode(string $ticketCode): ?array
    {
        $row = self::db()->table('tickets t')
            ->select([
                't.*',
                'od.requested_shoe_size AS shoe_size',
                'od.ticket_category',
                'od.unit_price',
                'od.id AS detail_db_id',
                'o.id AS order_db_id',
                'o.order_code',
                'o.customer_name',
                'o.order_date',
                'o.source',
                'o.status AS order_status',
                'u.user_code AS owner_user_code',
                's.name AS session_name',
                's.time_label AS session_time',
                'p.method AS payment_method',
                'p.status AS payment_status',
            ])
            ->join('order_details od', 'od.id = t.order_detail_id')
            ->join('orders o', 'o.id = od.order_id')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->join('skating_sessions s', 's.id = od.skating_session_id')
            ->join('payments p', 'p.id = (SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1)', 'left', false)
            ->where('t.ticket_code', strtoupper(trim($ticketCode)))
            ->get()->getRowArray();

        if (! $row) {
            return null;
        }

        $aid = self::db()->table('order_services os')
            ->select('sa.name')
            ->join('skating_aids sa', 'sa.id = os.skating_aid_id')
            ->where('os.order_detail_id', (int) $row['detail_db_id'])
            ->get()->getRowArray();
        if (! $aid) {
            $aid = self::db()->table('order_services os')
                ->select('sa.name')
                ->join('skating_aids sa', 'sa.id = os.skating_aid_id')
                ->where('os.order_id', (int) $row['order_db_id'])
                ->where('os.order_detail_id IS NULL', null, false)
                ->get()->getRowArray();
        }
        $lkr = self::db()->table('locker_rentals lr')
            ->select('l.name')
            ->join('lockers l', 'l.id = lr.locker_id')
            ->where('lr.order_detail_id', (int) $row['detail_db_id'])
            ->get()->getRowArray();
        if (! $lkr) {
            $lkr = self::db()->table('locker_rentals lr')
                ->select('l.name')
                ->join('lockers l', 'l.id = lr.locker_id')
                ->where('lr.order_id', (int) $row['order_db_id'])
                ->where('lr.order_detail_id IS NULL', null, false)
                ->get()->getRowArray();
        }

        $row['skating_aid']   = $aid['name'] ?? 'Tidak perlu';
        $row['locker']        = $lkr['name'] ?? 'Tidak perlu';
        $row['session_label'] = $row['session_name'] . ' (' . $row['session_time'] . ')';
        return $row;
    }

    public static function computeSummary(?string $period = null): array
    {
        $orders = self::getOrders();
        $today  = date('Y-m-d');
        $month  = date('Y-m');

        $totalRevenue        = 0;
        $totalVisitors       = 0;
        $paidTransactions    = 0;
        $pendingTransactions = 0;
        $walkinCount         = 0;
        $onlineCount         = 0;

        foreach ($orders as $order) {
            if ($period && $period !== 'Semua Periode') {
                if ($period === 'Hari Ini' && $order['tanggal'] !== $today) {
                    continue;
                }
                if ($period === 'Bulan Ini' && substr($order['tanggal'], 0, 7) !== $month) {
                    continue;
                }
            }

            if ($order['payment_status'] === 'Lunas') {
                $totalRevenue += (int) $order['total_amount'];
                $totalVisitors += (int) $order['qty'];
                $paidTransactions++;
            } elseif ($order['payment_status'] === 'Menunggu Pembayaran' && $order['order_status'] !== 'Dibatalkan') {
                $pendingTransactions++;
            }

            if ($order['source'] === 'Walk-In') {
                $walkinCount++;
            } else {
                $onlineCount++;
            }
        }

        return [
            'total_revenue'        => $totalRevenue,
            'total_visitors'       => $totalVisitors,
            'paid_transactions'    => $paidTransactions,
            'pending_transactions' => $pendingTransactions,
            'walkin_count'         => $walkinCount,
            'online_count'         => $onlineCount,
            'total_transactions'   => $paidTransactions + $pendingTransactions,
        ];
    }

    public static function getAnalyticsData(?string $period = null): array
    {
        $orders = self::getOrders();
        $today  = date('Y-m-d');
        $month  = date('Y-m');

        $revenueByChannel = ['Online' => 0, 'Walk-In' => 0];
        $revenueByMethod  = ['Cash' => 0, 'QRIS' => 0, 'Kartu Debit' => 0, 'Kartu Kredit' => 0];
        $visitorsByShift  = ['Shift Pagi' => 0, 'Shift Siang' => 0, 'Shift Malam' => 0];

        foreach ($orders as $order) {
            if ($period && $period !== 'Semua Periode') {
                if ($period === 'Hari Ini' && $order['tanggal'] !== $today) {
                    continue;
                }
                if ($period === 'Bulan Ini' && substr($order['tanggal'], 0, 7) !== $month) {
                    continue;
                }
            }
            if ($order['payment_status'] !== 'Lunas') {
                continue;
            }
            $src = $order['source'] ?? 'Online';
            $revenueByChannel[$src] = ($revenueByChannel[$src] ?? 0) + (int) $order['total_amount'];

            $method = $order['payment_method'] ?? 'Cash';
            if (isset($revenueByMethod[$method])) {
                $revenueByMethod[$method] += (int) $order['total_amount'];
            }

            $shift = $order['shift'] ?? 'Shift Siang';
            $visitorsByShift[$shift] = ($visitorsByShift[$shift] ?? 0) + (int) $order['qty'];
        }

        $sessions      = self::getSessionsForDate($today);
        $sessionLabels = [];
        $sessionFilled = [];
        $sessionQuota  = [];
        foreach ($sessions as $s) {
            $sessionLabels[] = $s['name'];
            $sessionFilled[] = (int) $s['filled'];
            $sessionQuota[]  = (int) $s['quota'];
        }

        return [
            'revenue_by_channel' => $revenueByChannel,
            'revenue_by_method'  => $revenueByMethod,
            'visitors_by_shift'  => $visitorsByShift,
            'session_labels'     => $sessionLabels,
            'session_filled'     => $sessionFilled,
            'session_quota'      => $sessionQuota,
        ];
    }

    public static function getPeriodKey(string $period): string
    {
        return match ($period) {
            'Hari Ini'  => date('Y-m-d'),
            'Bulan Ini' => date('Y-m'),
            default     => 'ALL',
        };
    }

    public static function getShoeRentals(?string $onlyStatus = null): array
    {
        $builder = self::db()->table('shoe_rentals sr')
            ->select('sr.*, sh.size AS shoe_size, t.ticket_code, o.order_code, u.name AS operator_name')
            ->join('shoes sh', 'sh.id = sr.shoe_id')
            ->join('tickets t', 't.id = sr.ticket_id', 'left')
            ->join('order_details od', 'od.id = t.order_detail_id', 'left')
            ->join('orders o', 'o.id = od.order_id', 'left')
            ->join('users u', 'u.id = sr.operator_id');

        if ($onlyStatus !== null) {
            $builder->where('sr.status', $onlyStatus);
        }

        $rows = $builder->orderBy('sr.id', 'DESC')->get()->getResultArray();

        return array_map(static fn(array $r) => [
            'id'            => $r['rental_code'],
            'db_id'         => (int) $r['id'],
            'customer_name' => $r['customer_name'],
            'ticket_code'   => $r['ticket_code'] ?? '-',
            'order_code'    => $r['order_code'] ?? '-',
            'shoe_size'     => $r['shoe_size'],
            'shoe_code'     => $r['shoe_unit_code'] ?? ('SIZE-' . $r['shoe_size']),
            'borrowed_at'   => self::formatDateTime($r['borrowed_at']),
            'returned_at'   => $r['returned_at'] ? self::formatDateTime($r['returned_at']) : null,
            'activity'      => $r['status'] === 'Selesai Dikembalikan' ? 'Pengembalian' : 'Peminjaman',
            'status'        => $r['status'],
            'operator'      => $r['operator_name'],
            'timestamp'     => self::formatTimeWib($r['returned_at'] ?? $r['borrowed_at']),
        ], $rows);
    }
}
