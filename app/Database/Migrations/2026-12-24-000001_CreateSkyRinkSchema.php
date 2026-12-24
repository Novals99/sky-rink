<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * SKY RINK — Complete Relational Schema Migration
 * Implements SDS Data Dictionary DM-01 through DM-13 plus justified operational extensions:
 * - session_slots (date-scoped capacity extension of DM-04)
 * - accessories & order_accessories (glove/sock sales)
 * - shift_verifications & report_verifications (UC-10, UC-15, UC-16)
 * - password_reset_tokens (single-use hashed reset tokens)
 * - audit_logs (immutable operational/security trail)
 */
class CreateSkyRinkSchema extends Migration
{
    public function up(): void
    {
        $tableAttrs = [
            'ENGINE'  => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ];

        // DM-01: users
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_code'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 160],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'          => ['type' => 'ENUM', 'constraint' => ['Customer', 'Kasir', 'Rink Operator', 'SPV Operasional', 'Manager', 'Owner'], 'default' => 'Customer'],
            'status'        => ['type' => 'ENUM', 'constraint' => ['Aktif', 'Nonaktif'], 'default' => 'Aktif'],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_by'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Sistem'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('user_code', 'uq_users_code');
        $this->forge->addUniqueKey('username', 'uq_users_username');
        $this->forge->addUniqueKey('email', 'uq_users_email');
        $this->forge->addKey(['role', 'status'], false, false, 'idx_users_role_status');
        $this->forge->createTable('users', true, $tableAttrs);

        // DM-04: skating_sessions (named skating_sessions to avoid conflict with PHP/CI4 sessions)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'session_code'  => ['type' => 'VARCHAR', 'constraint' => 16],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 60],
            'start_time'    => ['type' => 'TIME'],
            'end_time'      => ['type' => 'TIME'],
            'time_label'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'default_quota' => ['type' => 'INT', 'unsigned' => true, 'default' => 250],
            'shift'         => ['type' => 'ENUM', 'constraint' => ['Shift Pagi', 'Shift Siang', 'Shift Malam']],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('session_code', 'uq_skating_sessions_code');
        $this->forge->createTable('skating_sessions', true, $tableAttrs);

        // Extension of DM-04: session_slots (date-scoped capacity & status)
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'skating_session_id' => ['type' => 'INT', 'unsigned' => true],
            'slot_date'          => ['type' => 'DATE'],
            'quota'              => ['type' => 'INT', 'unsigned' => true, 'default' => 250],
            'filled'             => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status'             => ['type' => 'ENUM', 'constraint' => ['Tersedia', 'Hampir Penuh', 'Penuh', 'Sesi telah Selesai'], 'default' => 'Tersedia'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['skating_session_id', 'slot_date'], 'uq_session_slots_date');
        $this->forge->addKey('slot_date', false, false, 'idx_session_slots_date');
        $this->forge->addForeignKey('skating_session_id', 'skating_sessions', 'id', 'CASCADE', 'RESTRICT', 'fk_session_slots_session');
        $this->forge->createTable('session_slots', true, $tableAttrs);

        // DM-05: ticket_prices
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category'       => ['type' => 'ENUM', 'constraint' => ['Weekday', 'Weekend']],
            'price'          => ['type' => 'INT', 'unsigned' => true],
            'effective_date' => ['type' => 'DATE'],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'updated_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['category', 'is_active', 'effective_date'], false, false, 'idx_ticket_prices_lookup');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_ticket_prices_user');
        $this->forge->createTable('ticket_prices', true, $tableAttrs);

        // DM-02: orders
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_code'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'user_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'customer_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'source'        => ['type' => 'ENUM', 'constraint' => ['Online', 'Walk-In']],
            'order_date'    => ['type' => 'DATE'],
            'shift'         => ['type' => 'ENUM', 'constraint' => ['Shift Pagi', 'Shift Siang', 'Shift Malam']],
            'total_amount'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status'        => ['type' => 'ENUM', 'constraint' => ['Pending', 'Lunas', 'Gagal', 'Dibatalkan'], 'default' => 'Pending'],
            'created_by'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('order_code', 'uq_orders_code');
        $this->forge->addKey(['order_date', 'shift'], false, false, 'idx_orders_date_shift');
        $this->forge->addKey('user_id', false, false, 'idx_orders_user');
        $this->forge->addKey('status', false, false, 'idx_orders_status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_orders_user');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_orders_creator');
        $this->forge->createTable('orders', true, $tableAttrs);

        // DM-03: order_details
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id'            => ['type' => 'INT', 'unsigned' => true],
            'skating_session_id'  => ['type' => 'INT', 'unsigned' => true],
            'session_slot_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ticket_price_id'     => ['type' => 'INT', 'unsigned' => true],
            'ticket_category'     => ['type' => 'ENUM', 'constraint' => ['Weekday', 'Weekend']],
            'qty'                 => ['type' => 'INT', 'unsigned' => true],
            'unit_price'          => ['type' => 'INT', 'unsigned' => true],
            'subtotal'            => ['type' => 'INT', 'unsigned' => true],
            'requested_shoe_size' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => '39'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('order_id', false, false, 'idx_order_details_order');
        $this->forge->addKey('session_slot_id', false, false, 'idx_order_details_slot');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'fk_order_details_order');
        $this->forge->addForeignKey('skating_session_id', 'skating_sessions', 'id', 'CASCADE', 'RESTRICT', 'fk_order_details_session');
        $this->forge->addForeignKey('session_slot_id', 'session_slots', 'id', 'CASCADE', 'SET NULL', 'fk_order_details_slot');
        $this->forge->addForeignKey('ticket_price_id', 'ticket_prices', 'id', 'CASCADE', 'RESTRICT', 'fk_order_details_price');
        $this->forge->createTable('order_details', true, $tableAttrs);

        // DM-06: payments
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'payment_code' => ['type' => 'VARCHAR', 'constraint' => 32],
            'order_id'     => ['type' => 'INT', 'unsigned' => true],
            'method'       => ['type' => 'ENUM', 'constraint' => ['Belum dipilih', 'Cash', 'QRIS', 'Kartu Debit', 'Kartu Kredit'], 'default' => 'Belum dipilih'],
            'amount'       => ['type' => 'INT', 'unsigned' => true],
            'status'       => ['type' => 'ENUM', 'constraint' => ['Menunggu Pembayaran', 'Lunas', 'Gagal'], 'default' => 'Menunggu Pembayaran'],
            'paid_at'      => ['type' => 'DATETIME', 'null' => true],
            'confirmed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('payment_code', 'uq_payments_code');
        $this->forge->addKey('order_id', false, false, 'idx_payments_order');
        $this->forge->addKey('status', false, false, 'idx_payments_status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'fk_payments_order');
        $this->forge->addForeignKey('confirmed_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_payments_confirmer');
        $this->forge->createTable('payments', true, $tableAttrs);

        // DM-07: tickets
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 32],
            'order_detail_id' => ['type' => 'INT', 'unsigned' => true],
            'qr_token'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Belum Terbit', 'Aktif', 'Sudah Digunakan', 'Dibatalkan'], 'default' => 'Belum Terbit'],
            'issued_at'       => ['type' => 'DATETIME', 'null' => true],
            'validated_at'    => ['type' => 'DATETIME', 'null' => true],
            'validated_by'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('ticket_code', 'uq_tickets_code');
        $this->forge->addUniqueKey('qr_token', 'uq_tickets_qr_token');
        $this->forge->addKey('order_detail_id', false, false, 'idx_tickets_detail');
        $this->forge->addKey('status', false, false, 'idx_tickets_status');
        $this->forge->addForeignKey('order_detail_id', 'order_details', 'id', 'CASCADE', 'CASCADE', 'fk_tickets_detail');
        $this->forge->addForeignKey('validated_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_tickets_validator');
        $this->forge->createTable('tickets', true, $tableAttrs);

        // DM-08: shoes
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'shoe_code'           => ['type' => 'VARCHAR', 'constraint' => 32],
            'size'                => ['type' => 'VARCHAR', 'constraint' => 10],
            'condition_status'    => ['type' => 'ENUM', 'constraint' => ['Baik', 'Perlu Perawatan', 'Rusak'], 'default' => 'Baik'],
            'total_stock'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'borrowed_count'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'availability_status' => ['type' => 'ENUM', 'constraint' => ['Tersedia', 'Habis', 'Perawatan'], 'default' => 'Tersedia'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('shoe_code', 'uq_shoes_code');
        $this->forge->addUniqueKey('size', 'uq_shoes_size');
        $this->forge->createTable('shoes', true, $tableAttrs);

        // DM-09: shoe_rentals
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'rental_code'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'shoe_id'        => ['type' => 'INT', 'unsigned' => true],
            'ticket_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'operator_id'    => ['type' => 'INT', 'unsigned' => true],
            'customer_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'shoe_unit_code' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'borrowed_at'    => ['type' => 'DATETIME'],
            'returned_at'    => ['type' => 'DATETIME', 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['Sedang Dipinjam', 'Selesai Dikembalikan'], 'default' => 'Sedang Dipinjam'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('rental_code', 'uq_shoe_rentals_code');
        $this->forge->addKey(['shoe_id', 'status'], false, false, 'idx_shoe_rentals_shoe_status');
        $this->forge->addForeignKey('shoe_id', 'shoes', 'id', 'CASCADE', 'RESTRICT', 'fk_shoe_rentals_shoe');
        $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'CASCADE', 'SET NULL', 'fk_shoe_rentals_ticket');
        $this->forge->addForeignKey('operator_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_shoe_rentals_operator');
        $this->forge->createTable('shoe_rentals', true, $tableAttrs);

        // DM-10: skating_aids
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'aid_code'            => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price'               => ['type' => 'INT', 'unsigned' => true],
            'stock'               => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'availability_status' => ['type' => 'ENUM', 'constraint' => ['Tersedia', 'Habis', 'Nonaktif'], 'default' => 'Tersedia'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('aid_code', 'uq_skating_aids_code');
        $this->forge->createTable('skating_aids', true, $tableAttrs);

        // DM-11: order_services
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id'       => ['type' => 'INT', 'unsigned' => true],
            'skating_aid_id' => ['type' => 'INT', 'unsigned' => true],
            'qty'            => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'unit_price'     => ['type' => 'INT', 'unsigned' => true],
            'subtotal'       => ['type' => 'INT', 'unsigned' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['Dipesan', 'Digunakan', 'Selesai', 'Dibatalkan'], 'default' => 'Dipesan'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('order_id', false, false, 'idx_order_services_order');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'fk_order_services_order');
        $this->forge->addForeignKey('skating_aid_id', 'skating_aids', 'id', 'CASCADE', 'RESTRICT', 'fk_order_services_aid');
        $this->forge->createTable('order_services', true, $tableAttrs);

        // DM-12: lockers
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'locker_code'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 80],
            'price'               => ['type' => 'INT', 'unsigned' => true],
            'stock'               => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'availability_status' => ['type' => 'ENUM', 'constraint' => ['Tersedia', 'Habis', 'Nonaktif'], 'default' => 'Tersedia'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('locker_code', 'uq_lockers_code');
        $this->forge->createTable('lockers', true, $tableAttrs);

        // DM-13: locker_rentals
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id'   => ['type' => 'INT', 'unsigned' => true],
            'locker_id'  => ['type' => 'INT', 'unsigned' => true],
            'qty'        => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'unit_price' => ['type' => 'INT', 'unsigned' => true],
            'subtotal'   => ['type' => 'INT', 'unsigned' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'ended_at'   => ['type' => 'DATETIME', 'null' => true],
            'status'     => ['type' => 'ENUM', 'constraint' => ['Dipesan', 'Aktif', 'Selesai', 'Dibatalkan'], 'default' => 'Dipesan'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('order_id', false, false, 'idx_locker_rentals_order');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'fk_locker_rentals_order');
        $this->forge->addForeignKey('locker_id', 'lockers', 'id', 'CASCADE', 'RESTRICT', 'fk_locker_rentals_locker');
        $this->forge->createTable('locker_rentals', true, $tableAttrs);

        // Justified Extension: accessories & order_accessories (Sarung Tangan, Kaos Kaki)
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'accessory_code' => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'price'          => ['type' => 'INT', 'unsigned' => true],
            'stock'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('accessory_code', 'uq_accessories_code');
        $this->forge->createTable('accessories', true, $tableAttrs);

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id'     => ['type' => 'INT', 'unsigned' => true],
            'accessory_id' => ['type' => 'INT', 'unsigned' => true],
            'qty'          => ['type' => 'INT', 'unsigned' => true],
            'unit_price'   => ['type' => 'INT', 'unsigned' => true],
            'subtotal'     => ['type' => 'INT', 'unsigned' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('order_id', false, false, 'idx_order_accessories_order');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'fk_order_accessories_order');
        $this->forge->addForeignKey('accessory_id', 'accessories', 'id', 'CASCADE', 'RESTRICT', 'fk_order_accessories_item');
        $this->forge->createTable('order_accessories', true, $tableAttrs);

        // Justified Extension: shift_verifications (UC-10 / FR-08)
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'verification_date' => ['type' => 'DATE'],
            'shift'             => ['type' => 'ENUM', 'constraint' => ['Shift Pagi', 'Shift Siang', 'Shift Malam']],
            'status'            => ['type' => 'ENUM', 'constraint' => ['Menunggu Verifikasi', 'Terverifikasi'], 'default' => 'Menunggu Verifikasi'],
            'verified_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['verification_date', 'shift'], 'uq_shift_verifications_date_shift');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_shift_verif_user');
        $this->forge->createTable('shift_verifications', true, $tableAttrs);

        // Justified Extension: report_verifications (UC-15, UC-16 / FR-08)
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'period'      => ['type' => 'ENUM', 'constraint' => ['Hari Ini', 'Bulan Ini', 'Semua Periode']],
            'period_key'  => ['type' => 'VARCHAR', 'constraint' => 20],
            'status'      => ['type' => 'ENUM', 'constraint' => ['Menunggu Verifikasi', 'Terverifikasi'], 'default' => 'Menunggu Verifikasi'],
            'verified_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['period', 'period_key'], 'uq_report_verifications_key');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_report_verif_user');
        $this->forge->createTable('report_verifications', true, $tableAttrs);

        // Justified Security Extension: password_reset_tokens
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('token_hash', 'uq_pw_reset_hash');
        $this->forge->addKey('user_id', false, false, 'idx_pw_reset_user');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_pw_reset_user');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_pw_reset_creator');
        $this->forge->createTable('password_reset_tokens', true, $tableAttrs);

        // Justified Security/Compliance Extension: audit_logs
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'actor_user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'target_type'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'target_ref'    => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'metadata_json' => ['type' => 'TEXT', 'null' => true],
            'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['target_type', 'target_ref'], false, false, 'idx_audit_target');
        $this->forge->addKey('created_at', false, false, 'idx_audit_created');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_audit_actor');
        $this->forge->createTable('audit_logs', true, $tableAttrs);
    }

    public function down(): void
    {
        $tables = [
            'audit_logs',
            'password_reset_tokens',
            'report_verifications',
            'shift_verifications',
            'order_accessories',
            'accessories',
            'locker_rentals',
            'lockers',
            'order_services',
            'skating_aids',
            'shoe_rentals',
            'shoes',
            'tickets',
            'payments',
            'order_details',
            'orders',
            'ticket_prices',
            'session_slots',
            'skating_sessions',
            'users',
        ];
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
