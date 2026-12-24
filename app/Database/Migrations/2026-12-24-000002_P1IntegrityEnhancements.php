<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * P1 Integrity Enhancements (non-destructive; preserves all P0 seeded data):
 * - orders: reservation TTL (expires_at), quota & inventory idempotency timestamps, cancellation metadata
 * - order_services / locker_rentals: optional order_detail_id FK for per-ticket selection (F-26)
 * - shoes: reserved_count separated from borrowed_count to prevent double-counting (F-14)
 * - skating_aids / lockers: allocated_count tracking active reusable allocations (F-14)
 * - shift_verifications: immutable snapshots & pending-payment warning acknowledgement (F-17)
 * - code_sequences: atomic collision-free code sequence generator (F-27)
 */
class P1IntegrityEnhancements extends Migration
{
    public function up(): void
    {
        // 1. Extend orders
        $orderCols = [
            'expires_at'            => ['type' => 'DATETIME', 'null' => true, 'after' => 'status'],
            'quota_reserved_at'     => ['type' => 'DATETIME', 'null' => true, 'after' => 'expires_at'],
            'quota_released_at'     => ['type' => 'DATETIME', 'null' => true, 'after' => 'quota_reserved_at'],
            'inventory_deducted_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'quota_released_at'],
            'inventory_restored_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'inventory_deducted_at'],
            'cancelled_at'          => ['type' => 'DATETIME', 'null' => true, 'after' => 'inventory_restored_at'],
            'cancelled_by'          => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'cancelled_at'],
        ];
        foreach ($orderCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'orders')) {
                $this->forge->addColumn('orders', [$col => $def]);
            }
        }
        $this->db->query('ALTER TABLE orders ADD INDEX idx_orders_status_expires (status, expires_at)');
        $this->db->query('ALTER TABLE orders ADD CONSTRAINT fk_orders_canceller FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE');

        // Backfill P0 seeded orders so existing reservations are tracked properly
        $this->db->query("UPDATE orders SET quota_reserved_at = created_at, inventory_deducted_at = created_at WHERE quota_reserved_at IS NULL");

        // 2. Extend order_services with order_detail_id FK (per-ticket skating aid)
        if (! $this->db->fieldExists('order_detail_id', 'order_services')) {
            $this->forge->addColumn('order_services', [
                'order_detail_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'order_id'],
            ]);
            $this->db->query('ALTER TABLE order_services ADD INDEX idx_order_services_detail (order_detail_id)');
            $this->db->query('ALTER TABLE order_services ADD CONSTRAINT fk_order_services_detail FOREIGN KEY (order_detail_id) REFERENCES order_details(id) ON DELETE CASCADE ON UPDATE CASCADE');
        }

        // 3. Extend locker_rentals with order_detail_id FK (per-ticket locker option)
        if (! $this->db->fieldExists('order_detail_id', 'locker_rentals')) {
            $this->forge->addColumn('locker_rentals', [
                'order_detail_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'order_id'],
            ]);
            $this->db->query('ALTER TABLE locker_rentals ADD INDEX idx_locker_rentals_detail (order_detail_id)');
            $this->db->query('ALTER TABLE locker_rentals ADD CONSTRAINT fk_locker_rentals_detail FOREIGN KEY (order_detail_id) REFERENCES order_details(id) ON DELETE CASCADE ON UPDATE CASCADE');
        }

        // 4. Extend shoes with reserved_count (distinct from physically borrowed_count)
        if (! $this->db->fieldExists('reserved_count', 'shoes')) {
            $this->forge->addColumn('shoes', [
                'reserved_count' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'borrowed_count'],
            ]);
        }

        // 5. Extend skating_aids & lockers with allocated_count (reusable equipment tracking)
        if (! $this->db->fieldExists('allocated_count', 'skating_aids')) {
            $this->forge->addColumn('skating_aids', [
                'allocated_count' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'stock'],
            ]);
            $this->db->query("
                UPDATE skating_aids sa
                SET sa.allocated_count = COALESCE((
                    SELECT SUM(os.qty) FROM order_services os
                    JOIN orders o ON o.id = os.order_id
                    WHERE os.skating_aid_id = sa.id
                      AND os.status IN ('Dipesan', 'Digunakan')
                      AND o.status IN ('Pending', 'Lunas')
                ), 0)
            ");
        }

        if (! $this->db->fieldExists('allocated_count', 'lockers')) {
            $this->forge->addColumn('lockers', [
                'allocated_count' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'stock'],
            ]);
            $this->db->query("
                UPDATE lockers l
                SET l.allocated_count = COALESCE((
                    SELECT SUM(lr.qty) FROM locker_rentals lr
                    JOIN orders o ON o.id = lr.order_id
                    WHERE lr.locker_id = l.id
                      AND lr.status IN ('Dipesan', 'Aktif')
                      AND o.status IN ('Pending', 'Lunas')
                ), 0)
            ");
        }

        // 6. Extend shift_verifications with audit snapshots & pending acknowledgement
        $svCols = [
            'tx_count_snapshot'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'status'],
            'tx_total_snapshot'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'tx_count_snapshot'],
            'pending_count_snapshot' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'tx_total_snapshot'],
            'warning_acknowledged'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'pending_count_snapshot'],
        ];
        foreach ($svCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'shift_verifications')) {
                $this->forge->addColumn('shift_verifications', [$col => $def]);
            }
        }

        // 7. Create atomic code_sequences table for race-free ORD/PAY/TKT/RNT numbering
        $this->forge->addField([
            'seq_key'     => ['type' => 'VARCHAR', 'constraint' => 32],
            'current_val' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('seq_key');
        $this->forge->createTable('code_sequences', true, [
            'ENGINE'                => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE'               => 'utf8mb4_unicode_ci',
        ]);

        // Seed code_sequences from current max existing codes so no collisions occur
        $todayTag = date('Ymd');
        $maxOrd   = $this->db->table('orders')->selectMax('order_code')->like('order_code', 'ORD-' . $todayTag . '-', 'after')->get()->getRowArray();
        $ordSeq   = 0;
        if (! empty($maxOrd['order_code'])) {
            $parts  = explode('-', $maxOrd['order_code']);
            $ordSeq = (int) end($parts);
        }
        $maxTkt = $this->db->table('tickets')->selectMax('ticket_code')->like('ticket_code', 'TKT-' . $todayTag . '-', 'after')->get()->getRowArray();
        $tktSeq = 0;
        if (! empty($maxTkt['ticket_code'])) {
            $parts  = explode('-', $maxTkt['ticket_code']);
            $tktSeq = (int) end($parts);
        }
        $maxRnt = $this->db->table('shoe_rentals')->selectMax('rental_code')->get()->getRowArray();
        $rntSeq = 0;
        if (! empty($maxRnt['rental_code']) && preg_match('/^RNT-(\d+)/', $maxRnt['rental_code'], $m)) {
            $rntSeq = (int) $m[1];
        }

        $now = date('Y-m-d H:i:s');
        foreach ([
            ['seq_key' => 'ORD-' . $todayTag, 'current_val' => $ordSeq],
            ['seq_key' => 'PAY-' . $todayTag, 'current_val' => $ordSeq],
            ['seq_key' => 'TKT-' . $todayTag, 'current_val' => $tktSeq],
            ['seq_key' => 'RNT-GLOBAL',       'current_val' => $rntSeq],
        ] as $seqRow) {
            $seqRow['updated_at'] = $now;
            $this->db->table('code_sequences')->ignore(true)->insert($seqRow);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('code_sequences', true);

        foreach (['warning_acknowledged', 'pending_count_snapshot', 'tx_total_snapshot', 'tx_count_snapshot'] as $col) {
            if ($this->db->fieldExists($col, 'shift_verifications')) {
                $this->forge->dropColumn('shift_verifications', $col);
            }
        }
        if ($this->db->fieldExists('allocated_count', 'lockers')) {
            $this->forge->dropColumn('lockers', 'allocated_count');
        }
        if ($this->db->fieldExists('allocated_count', 'skating_aids')) {
            $this->forge->dropColumn('skating_aids', 'allocated_count');
        }
        if ($this->db->fieldExists('reserved_count', 'shoes')) {
            $this->forge->dropColumn('shoes', 'reserved_count');
        }
        if ($this->db->fieldExists('order_detail_id', 'locker_rentals')) {
            $this->db->query('ALTER TABLE locker_rentals DROP FOREIGN KEY fk_locker_rentals_detail');
            $this->forge->dropColumn('locker_rentals', 'order_detail_id');
        }
        if ($this->db->fieldExists('order_detail_id', 'order_services')) {
            $this->db->query('ALTER TABLE order_services DROP FOREIGN KEY fk_order_services_detail');
            $this->forge->dropColumn('order_services', 'order_detail_id');
        }

        $this->db->query('ALTER TABLE orders DROP FOREIGN KEY fk_orders_canceller');
        $this->db->query('ALTER TABLE orders DROP INDEX idx_orders_status_expires');
        foreach (['cancelled_by', 'cancelled_at', 'inventory_restored_at', 'inventory_deducted_at', 'quota_released_at', 'quota_reserved_at', 'expires_at'] as $col) {
            if ($this->db->fieldExists($col, 'orders')) {
                $this->forge->dropColumn('orders', $col);
            }
        }
    }
}
