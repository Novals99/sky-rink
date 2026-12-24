<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Idempotent SKY RINK database seeder.
 * Reads initial seed password from environment (`seed.defaultPassword` or `SEED_DEFAULT_PASSWORD`);
 * generates a random password if unset so no plaintext secret is hardcoded in source code.
 */
class SkyRinkSeeder extends Seeder
{
    public function run(): void
    {
        $now   = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $dayOfWeek = (int) date('N', strtotime($today));
        $todayCat  = ($dayOfWeek >= 6) ? 'Weekend' : 'Weekday';
        $dateTag   = date('Ymd', strtotime($today));

        $rawPassword = getenv('SEED_DEFAULT_PASSWORD') ?: env('seed.defaultPassword');
        if (! is_string($rawPassword) || $rawPassword === '') {
            $rawPassword = bin2hex(random_bytes(8));
            if (is_cli()) {
                CLI::write('Generated random initial password for seeded accounts (set seed.defaultPassword in .env to override): ' . $rawPassword, 'yellow');
            }
        }
        $passwordHash = password_hash($rawPassword, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);

        // 1. Seed Users (DM-01)
        $users = [
            ['user_code' => 'USR-01', 'name' => 'Ayu Lestari',    'username' => 'ayu.kasir',     'email' => 'ayu.lestari@arena.id',  'phone' => '081211112222', 'role' => 'Kasir',           'status' => 'Aktif',    'created_by' => 'Manager'],
            ['user_code' => 'USR-02', 'name' => 'Bima Pratama',   'username' => 'bima.rink',     'email' => 'bima.rink@arena.id',    'phone' => '081211113333', 'role' => 'Rink Operator',   'status' => 'Aktif',    'created_by' => 'Manager'],
            ['user_code' => 'USR-03', 'name' => 'Citra Maharani', 'username' => 'citra.owner',   'email' => 'citra.owner@arena.id',  'phone' => '081211114444', 'role' => 'Owner',           'status' => 'Aktif',    'created_by' => 'Sistem'],
            ['user_code' => 'USR-04', 'name' => 'Dimas Saputra',  'username' => 'dimas.kasir',   'email' => 'dimas.saputra@arena.id','phone' => '081211115555', 'role' => 'Kasir',           'status' => 'Aktif',    'created_by' => 'Manager'],
            ['user_code' => 'USR-05', 'name' => 'Eka Wulandari',  'username' => 'eka.rink',      'email' => 'eka.rink@arena.id',     'phone' => '081211116666', 'role' => 'Rink Operator',   'status' => 'Nonaktif', 'created_by' => 'Manager'],
            ['user_code' => 'USR-06', 'name' => 'Fajar Nugroho',  'username' => 'fajar.spv',     'email' => 'fajar.spv@arena.id',    'phone' => '081211117777', 'role' => 'SPV Operasional', 'status' => 'Aktif',    'created_by' => 'Manager'],
            ['user_code' => 'USR-07', 'name' => 'Rina Kusuma',    'username' => 'rina.manager',  'email' => 'rina.manager@arena.id', 'phone' => '081211118888', 'role' => 'Manager',         'status' => 'Aktif',    'created_by' => 'Sistem'],
            ['user_code' => 'USR-08', 'name' => 'Andi Wijaya',    'username' => 'andi.customer', 'email' => 'andi@gmail.com',        'phone' => '081234567890', 'role' => 'Customer',        'status' => 'Aktif',    'created_by' => 'Registrasi Mandiri'],
            ['user_code' => 'USR-09', 'name' => 'Sari Dewi',      'username' => 'sari.customer', 'email' => 'sari@gmail.com',        'phone' => '081298765432', 'role' => 'Customer',        'status' => 'Aktif',    'created_by' => 'Registrasi Mandiri'],
        ];

        $userIds = [];
        foreach ($users as $u) {
            $existing = $this->db->table('users')->where('user_code', $u['user_code'])->get()->getRowArray();
            if ($existing) {
                $userIds[$u['user_code']] = (int) $existing['id'];
            } else {
                $u['password_hash'] = $passwordHash;
                $u['created_at']    = $now;
                $u['updated_at']    = $now;
                $this->db->table('users')->insert($u);
                $userIds[$u['user_code']] = (int) $this->db->insertID();
            }
        }

        // 2. Seed Skating Sessions (DM-04) & Today's Session Slots
        $sessions = [
            ['session_code' => 'SES-1', 'name' => 'Sesi 1', 'start_time' => '10:00:00', 'end_time' => '12:00:00', 'time_label' => '10.00 WIB - 12.00 WIB', 'default_quota' => 250, 'shift' => 'Shift Pagi',  'filled' => 200, 'status' => 'Sesi telah Selesai'],
            ['session_code' => 'SES-2', 'name' => 'Sesi 2', 'start_time' => '12:30:00', 'end_time' => '14:30:00', 'time_label' => '12.30 WIB - 14.30 WIB', 'default_quota' => 250, 'shift' => 'Shift Siang', 'filled' => 250, 'status' => 'Penuh'],
            ['session_code' => 'SES-3', 'name' => 'Sesi 3', 'start_time' => '15:00:00', 'end_time' => '17:00:00', 'time_label' => '15.00 WIB - 17.00 WIB', 'default_quota' => 250, 'shift' => 'Shift Siang', 'filled' => 120, 'status' => 'Tersedia'],
            ['session_code' => 'SES-4', 'name' => 'Sesi 4', 'start_time' => '17:30:00', 'end_time' => '19:30:00', 'time_label' => '17.30 WIB - 19.30 WIB', 'default_quota' => 250, 'shift' => 'Shift Malam', 'filled' => 45,  'status' => 'Tersedia'],
            ['session_code' => 'SES-5', 'name' => 'Sesi 5', 'start_time' => '20:00:00', 'end_time' => '22:00:00', 'time_label' => '20.00 WIB - 22.00 WIB', 'default_quota' => 250, 'shift' => 'Shift Malam', 'filled' => 12,  'status' => 'Tersedia'],
        ];

        $sessionIds = [];
        $slotIds    = [];
        foreach ($sessions as $s) {
            $existing = $this->db->table('skating_sessions')->where('session_code', $s['session_code'])->get()->getRowArray();
            if ($existing) {
                $sid = (int) $existing['id'];
            } else {
                $this->db->table('skating_sessions')->insert([
                    'session_code'  => $s['session_code'],
                    'name'          => $s['name'],
                    'start_time'    => $s['start_time'],
                    'end_time'      => $s['end_time'],
                    'time_label'    => $s['time_label'],
                    'default_quota' => $s['default_quota'],
                    'shift'         => $s['shift'],
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $sid = (int) $this->db->insertID();
            }
            $sessionIds[$s['session_code']] = $sid;

            $slot = $this->db->table('session_slots')
                ->where('skating_session_id', $sid)
                ->where('slot_date', $today)
                ->get()->getRowArray();
            if ($slot) {
                $slotIds[$s['session_code']] = (int) $slot['id'];
            } else {
                $this->db->table('session_slots')->insert([
                    'skating_session_id' => $sid,
                    'slot_date'          => $today,
                    'quota'              => $s['default_quota'],
                    'filled'             => $s['filled'],
                    'status'             => $s['status'],
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $slotIds[$s['session_code']] = (int) $this->db->insertID();
            }
        }

        // 3. Seed Ticket Prices (DM-05)
        $priceIds = [];
        foreach (['Weekday' => 125000, 'Weekend' => 160000] as $cat => $price) {
            $existing = $this->db->table('ticket_prices')
                ->where('category', $cat)
                ->where('is_active', 1)
                ->get()->getRowArray();
            if ($existing) {
                $priceIds[$cat] = (int) $existing['id'];
            } else {
                $this->db->table('ticket_prices')->insert([
                    'category'       => $cat,
                    'price'          => $price,
                    'effective_date' => '2026-01-01',
                    'is_active'      => 1,
                    'updated_by'     => $userIds['USR-07'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                $priceIds[$cat] = (int) $this->db->insertID();
            }
        }

        // 4. Seed Inventory (DM-08, DM-10, DM-12, accessories)
        $shoes = [
            ['size' => '35', 'stock' => 14, 'borrowed' => 2],
            ['size' => '36', 'stock' => 18, 'borrowed' => 3],
            ['size' => '37', 'stock' => 20, 'borrowed' => 4],
            ['size' => '38', 'stock' => 22, 'borrowed' => 5],
            ['size' => '39', 'stock' => 20, 'borrowed' => 3],
            ['size' => '40', 'stock' => 18, 'borrowed' => 2],
            ['size' => '41', 'stock' => 16, 'borrowed' => 2],
            ['size' => '42', 'stock' => 15, 'borrowed' => 1],
            ['size' => '43', 'stock' => 12, 'borrowed' => 1],
        ];
        $shoeIds = [];
        foreach ($shoes as $sh) {
            $existing = $this->db->table('shoes')->where('size', $sh['size'])->get()->getRowArray();
            if ($existing) {
                $shoeIds[$sh['size']] = (int) $existing['id'];
            } else {
                $this->db->table('shoes')->insert([
                    'shoe_code'           => 'SIZE-' . $sh['size'],
                    'size'                => $sh['size'],
                    'condition_status'    => 'Baik',
                    'total_stock'         => $sh['stock'],
                    'borrowed_count'      => $sh['borrowed'],
                    'availability_status' => ($sh['stock'] > $sh['borrowed']) ? 'Tersedia' : 'Habis',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
                $shoeIds[$sh['size']] = (int) $this->db->insertID();
            }
        }

        $aids = [
            ['aid_code' => 'AID-1', 'name' => 'Penguin Skating Aid', 'description' => 'Alat bantu skating berbentuk penguin untuk pemula', 'price' => 35000, 'stock' => 15],
            ['aid_code' => 'AID-2', 'name' => 'Seal Skating Aid',    'description' => 'Alat bantu skating berbentuk anjing laut untuk pemula', 'price' => 35000, 'stock' => 10],
        ];
        $aidIds = [];
        foreach ($aids as $a) {
            $existing = $this->db->table('skating_aids')->where('aid_code', $a['aid_code'])->get()->getRowArray();
            if ($existing) {
                $aidIds[$a['aid_code']] = (int) $existing['id'];
            } else {
                $a['availability_status'] = $a['stock'] > 0 ? 'Tersedia' : 'Habis';
                $a['created_at'] = $now;
                $a['updated_at'] = $now;
                $this->db->table('skating_aids')->insert($a);
                $aidIds[$a['aid_code']] = (int) $this->db->insertID();
            }
        }

        $lockers = [
            ['locker_code' => 'LKR-1', 'name' => 'Loker Reguler', 'price' => 20000, 'stock' => 20],
            ['locker_code' => 'LKR-2', 'name' => 'Loker Besar',   'price' => 30000, 'stock' => 10],
        ];
        $lockerIds = [];
        foreach ($lockers as $l) {
            $existing = $this->db->table('lockers')->where('locker_code', $l['locker_code'])->get()->getRowArray();
            if ($existing) {
                $lockerIds[$l['locker_code']] = (int) $existing['id'];
            } else {
                $l['availability_status'] = $l['stock'] > 0 ? 'Tersedia' : 'Habis';
                $l['created_at'] = $now;
                $l['updated_at'] = $now;
                $this->db->table('lockers')->insert($l);
                $lockerIds[$l['locker_code']] = (int) $this->db->insertID();
            }
        }

        $accs = [
            ['accessory_code' => 'ACC-1', 'name' => 'Sarung Tangan', 'price' => 25000, 'stock' => 40],
            ['accessory_code' => 'ACC-2', 'name' => 'Kaos Kaki',     'price' => 15000, 'stock' => 55],
        ];
        $accIds = [];
        foreach ($accs as $ac) {
            $existing = $this->db->table('accessories')->where('accessory_code', $ac['accessory_code'])->get()->getRowArray();
            if ($existing) {
                $accIds[$ac['accessory_code']] = (int) $existing['id'];
            } else {
                $ac['is_active']  = 1;
                $ac['created_at'] = $now;
                $ac['updated_at'] = $now;
                $this->db->table('accessories')->insert($ac);
                $accIds[$ac['accessory_code']] = (int) $this->db->insertID();
            }
        }

        // 5. Seed Orders with RECONCILED tariff pricing (DM-02, DM-03, DM-06, DM-07, DM-11, DM-13, order_accessories)
        $unitPrice = ($todayCat === 'Weekend') ? 160000 : 125000;
        $priceId   = $priceIds[$todayCat];

        $seedOrders = [
            [
                'order_code'     => 'ORD-' . $dateTag . '-001',
                'ticket_code'    => 'TKT-' . $dateTag . '-001',
                'user_code'      => 'USR-08',
                'customer_name'  => 'Andi Wijaya',
                'source'         => 'Online',
                'session_code'   => 'SES-3',
                'shift'          => 'Shift Siang',
                'qty'            => 2,
                'shoe_size'      => '40',
                'aid_code'       => 'AID-1',
                'locker_code'    => 'LKR-1',
                'gloves_qty'     => 1,
                'socks_qty'      => 1,
                'method'         => 'QRIS',
                'payment_status' => 'Menunggu Pembayaran',
                'order_status'   => 'Pending',
                'ticket_status'  => 'Belum Terbit',
                'validated_at'   => null,
            ],
            [
                'order_code'     => 'ORD-' . $dateTag . '-002',
                'ticket_code'    => 'TKT-' . $dateTag . '-002',
                'user_code'      => 'USR-09',
                'customer_name'  => 'Sari Dewi',
                'source'         => 'Online',
                'session_code'   => 'SES-3',
                'shift'          => 'Shift Siang',
                'qty'            => 1,
                'shoe_size'      => '37',
                'aid_code'       => null,
                'locker_code'    => 'LKR-1',
                'gloves_qty'     => 0,
                'socks_qty'      => 1,
                'method'         => 'Cash',
                'payment_status' => 'Lunas',
                'order_status'   => 'Lunas',
                'ticket_status'  => 'Aktif',
                'validated_at'   => null,
            ],
            [
                'order_code'     => 'ORD-' . $dateTag . '-003',
                'ticket_code'    => 'TKT-' . $dateTag . '-003',
                'user_code'      => null,
                'customer_name'  => 'Pengunjung Walk-In #1',
                'source'         => 'Walk-In',
                'session_code'   => 'SES-1',
                'shift'          => 'Shift Pagi',
                'qty'            => 2,
                'shoe_size'      => '41',
                'aid_code'       => 'AID-2',
                'locker_code'    => null,
                'gloves_qty'     => 2,
                'socks_qty'      => 0,
                'method'         => 'QRIS',
                'payment_status' => 'Lunas',
                'order_status'   => 'Lunas',
                'ticket_status'  => 'Sudah Digunakan',
                'validated_at'   => $today . ' 10:08:00',
            ],
            [
                'order_code'     => 'ORD-' . $dateTag . '-004',
                'ticket_code'    => 'TKT-' . $dateTag . '-004',
                'user_code'      => null,
                'customer_name'  => 'Pengunjung Walk-In #2',
                'source'         => 'Walk-In',
                'session_code'   => 'SES-4',
                'shift'          => 'Shift Malam',
                'qty'            => 1,
                'shoe_size'      => '38',
                'aid_code'       => null,
                'locker_code'    => null,
                'gloves_qty'     => 0,
                'socks_qty'      => 0,
                'method'         => 'Cash',
                'payment_status' => 'Lunas',
                'order_status'   => 'Lunas',
                'ticket_status'  => 'Aktif',
                'validated_at'   => null,
            ],
        ];

        $ticketIds = [];
        foreach ($seedOrders as $idx => $so) {
            $existingOrder = $this->db->table('orders')->where('order_code', $so['order_code'])->get()->getRowArray();
            if ($existingOrder) {
                $existingTkt = $this->db->table('tickets')->where('ticket_code', $so['ticket_code'])->get()->getRowArray();
                if ($existingTkt) {
                    $ticketIds[$so['ticket_code']] = (int) $existingTkt['id'];
                }
                continue;
            }

            $ticketSub = $so['qty'] * $unitPrice;
            $aidPrice  = $so['aid_code'] ? 35000 : 0;
            $lkrPrice  = $so['locker_code'] ? 20000 : 0;
            $glvSub    = $so['gloves_qty'] * 25000;
            $sckSub    = $so['socks_qty'] * 15000;
            $total     = $ticketSub + $aidPrice + $lkrPrice + $glvSub + $sckSub;

            $userId = $so['user_code'] ? $userIds[$so['user_code']] : null;
            $this->db->table('orders')->insert([
                'order_code'    => $so['order_code'],
                'user_id'       => $userId,
                'customer_name' => $so['customer_name'],
                'source'        => $so['source'],
                'order_date'    => $today,
                'shift'         => $so['shift'],
                'total_amount'  => $total,
                'status'        => $so['order_status'],
                'created_by'    => $userId ?? $userIds['USR-01'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $orderId = (int) $this->db->insertID();

            $this->db->table('order_details')->insert([
                'order_id'            => $orderId,
                'skating_session_id'  => $sessionIds[$so['session_code']],
                'session_slot_id'     => $slotIds[$so['session_code']],
                'ticket_price_id'     => $priceId,
                'ticket_category'     => $todayCat,
                'qty'                 => $so['qty'],
                'unit_price'          => $unitPrice,
                'subtotal'            => $ticketSub,
                'requested_shoe_size' => $so['shoe_size'],
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $detailId = (int) $this->db->insertID();

            if ($so['aid_code']) {
                $this->db->table('order_services')->insert([
                    'order_id'       => $orderId,
                    'skating_aid_id' => $aidIds[$so['aid_code']],
                    'qty'            => 1,
                    'unit_price'     => $aidPrice,
                    'subtotal'       => $aidPrice,
                    'status'         => $so['payment_status'] === 'Lunas' ? 'Digunakan' : 'Dipesan',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            if ($so['locker_code']) {
                $this->db->table('locker_rentals')->insert([
                    'order_id'   => $orderId,
                    'locker_id'  => $lockerIds[$so['locker_code']],
                    'qty'        => 1,
                    'unit_price' => $lkrPrice,
                    'subtotal'   => $lkrPrice,
                    'status'     => $so['payment_status'] === 'Lunas' ? 'Aktif' : 'Dipesan',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($so['gloves_qty'] > 0) {
                $this->db->table('order_accessories')->insert([
                    'order_id'     => $orderId,
                    'accessory_id' => $accIds['ACC-1'],
                    'qty'          => $so['gloves_qty'],
                    'unit_price'   => 25000,
                    'subtotal'     => $glvSub,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            if ($so['socks_qty'] > 0) {
                $this->db->table('order_accessories')->insert([
                    'order_id'     => $orderId,
                    'accessory_id' => $accIds['ACC-2'],
                    'qty'          => $so['socks_qty'],
                    'unit_price'   => 15000,
                    'subtotal'     => $sckSub,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            $this->db->table('payments')->insert([
                'payment_code' => 'PAY-' . $dateTag . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                'order_id'     => $orderId,
                'method'       => $so['method'],
                'amount'       => $total,
                'status'       => $so['payment_status'],
                'paid_at'      => $so['payment_status'] === 'Lunas' ? $now : null,
                'confirmed_by' => $so['payment_status'] === 'Lunas' ? $userIds['USR-01'] : null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $this->db->table('tickets')->insert([
                'ticket_code'     => $so['ticket_code'],
                'order_detail_id' => $detailId,
                'qr_token'        => bin2hex(random_bytes(16)),
                'status'          => $so['ticket_status'],
                'issued_at'       => $so['payment_status'] === 'Lunas' ? $now : null,
                'validated_at'    => $so['validated_at'],
                'validated_by'    => $so['validated_at'] ? $userIds['USR-02'] : null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $ticketIds[$so['ticket_code']] = (int) $this->db->insertID();
        }

        // 6. Seed Shoe Rentals (DM-09)
        $seedRentals = [
            [
                'rental_code'    => 'RNT-001',
                'shoe_id'        => $shoeIds['41'],
                'ticket_id'      => $ticketIds['TKT-' . $dateTag . '-003'] ?? null,
                'operator_id'    => $userIds['USR-02'],
                'customer_name'  => 'Pengunjung Walk-In #1',
                'shoe_unit_code' => 'SKT-41-04',
                'borrowed_at'    => $today . ' 10:15:00',
                'returned_at'    => $today . ' 12:05:00',
                'status'         => 'Selesai Dikembalikan',
            ],
            [
                'rental_code'    => 'RNT-002',
                'shoe_id'        => $shoeIds['37'],
                'ticket_id'      => $ticketIds['TKT-' . $dateTag . '-002'] ?? null,
                'operator_id'    => $userIds['USR-02'],
                'customer_name'  => 'Sari Dewi',
                'shoe_unit_code' => 'SKT-37-02',
                'borrowed_at'    => $today . ' 14:50:00',
                'returned_at'    => null,
                'status'         => 'Sedang Dipinjam',
            ],
        ];
        foreach ($seedRentals as $r) {
            if (! $this->db->table('shoe_rentals')->where('rental_code', $r['rental_code'])->get()->getRowArray()) {
                $r['created_at'] = $now;
                $r['updated_at'] = $now;
                $this->db->table('shoe_rentals')->insert($r);
            }
        }

        // 7. Seed Shift & Report Verifications
        if (! $this->db->table('shift_verifications')->where('verification_date', $today)->where('shift', 'Shift Pagi')->get()->getRowArray()) {
            $this->db->table('shift_verifications')->insert([
                'verification_date' => $today,
                'shift'             => 'Shift Pagi',
                'status'            => 'Terverifikasi',
                'verified_by'       => $userIds['USR-06'],
                'verified_at'       => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        $monthKey = date('Y-m');
        if (! $this->db->table('report_verifications')->where('period', 'Bulan Ini')->where('period_key', $monthKey)->get()->getRowArray()) {
            $this->db->table('report_verifications')->insert([
                'period'      => 'Bulan Ini',
                'period_key'  => $monthKey,
                'status'      => 'Terverifikasi',
                'verified_by' => $userIds['USR-07'],
                'verified_at' => $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        // 8. Sync code_sequences with seeded prefixes so nextCode() never collides on fresh DBs
        $seqSeeds = [
            'ORD-' . $dateTag => 4,
            'PAY-' . $dateTag => 4,
            'TKT-' . $dateTag => 4,
            'RNT-GLOBAL'      => 2,
        ];
        foreach ($seqSeeds as $seqKey => $minVal) {
            $this->db->query(
                'INSERT INTO code_sequences (seq_key, current_val, updated_at) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE current_val = GREATEST(current_val, ?), updated_at = ?',
                [$seqKey, $minVal, $now, $minVal, $now]
            );
        }
    }
}
