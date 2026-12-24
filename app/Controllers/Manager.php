<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Models\AuditLogModel;
use App\Models\PasswordResetTokenModel;
use App\Models\TicketPriceModel;
use App\Models\UserModel;

class Manager extends BaseController
{
    /**
     * Decision B (Approved Requirement Change vs SDS FR-09):
     * Manager CANNOT create, edit, deactivate, or reset Owner accounts.
     */
    private const MANAGED_ROLES = ['Kasir', 'Rink Operator', 'SPV Operasional'];

    private const ALLOWED_SESSION_STATUSES = ['Tersedia', 'Hampir Penuh', 'Penuh', 'Sesi telah Selesai'];
    private const ALLOWED_PERIODS          = ['Hari Ini', 'Bulan Ini', 'Semua Periode'];

    /**
     * UI-10: Kelola Jadwal Sesi & Kuota (UC-11 / FR-07).
     */
    public function jadwal()
    {
        $today = date('Y-m-d');
        return view('manager/jadwal', [
            'title'     => 'Kelola Jadwal Sesi & Kuota - Manager',
            'activeTab' => 'jadwal',
            'sessions'  => ArenaRepository::getSessionsForDate($today),
        ]);
    }

    public function updateJadwal()
    {
        $db          = ArenaRepository::db();
        $user        = session('current_user');
        $today       = date('Y-m-d');
        $sessionCode = (string) $this->request->getPost('session_id');
        $timeLabel   = trim((string) $this->request->getPost('time_label'));
        $rawQuota    = $this->request->getPost('quota');
        $status      = (string) $this->request->getPost('status');

        if (! is_numeric($rawQuota) || (int) $rawQuota < 10 || (int) $rawQuota > 500) {
            return redirect()->to('/manager/jadwal')->with('error', 'Kuota pengunjung harus berupa angka antara 10 dan 500.');
        }
        $quota = (int) $rawQuota;

        if (! in_array($status, self::ALLOWED_SESSION_STATUSES, true)) {
            return redirect()->to('/manager/jadwal')->with('error', 'Status sesi tidak valid.');
        }

        $sess = $db->table('skating_sessions')->where('session_code', $sessionCode)->get()->getRowArray();
        if (! $sess) {
            return redirect()->to('/manager/jadwal')->with('error', 'Sesi tidak ditemukan.');
        }

        ArenaRepository::getSessionsForDate($today);
        $slot = $db->table('session_slots')
            ->where('skating_session_id', (int) $sess['id'])
            ->where('slot_date', $today)
            ->get()->getRowArray();

        if ($slot && $quota < (int) $slot['filled']) {
            return redirect()->to('/manager/jadwal')
                ->with('error', 'Kuota tidak boleh lebih kecil dari jumlah pengunjung terdaftar (' . $slot['filled'] . ').');
        }

        $now = date('Y-m-d H:i:s');
        if ($timeLabel !== '') {
            $db->table('skating_sessions')->where('id', (int) $sess['id'])->update([
                'time_label'    => $timeLabel,
                'default_quota' => $quota,
                'updated_at'    => $now,
            ]);
        }

        if ($slot) {
            $effectiveStatus = $status;
            if ((int) $slot['filled'] >= $quota && $status !== 'Sesi telah Selesai') {
                $effectiveStatus = 'Penuh';
            }
            $db->table('session_slots')->where('id', (int) $slot['id'])->update([
                'quota'      => $quota,
                'status'     => $effectiveStatus,
                'updated_at' => $now,
            ]);
        }

        AuditLogModel::record((int) $user['db_id'], 'update_schedule', 'skating_session', $sessionCode, ['quota' => $quota, 'status' => $status]);

        return redirect()->to('/manager/jadwal')->with('success', 'Jadwal & kuota ' . $sess['name'] . ' berhasil diperbarui.');
    }

    /**
     * UI-11: Kelola Akun Pengguna (UC-12 / FR-09 with Decision B separation of duties).
     */
    public function pengguna()
    {
        $search       = trim((string) ($this->request->getGet('q') ?: ''));
        $roleFilter   = (string) ($this->request->getGet('role') ?: 'Semua peran');
        $statusFilter = (string) ($this->request->getGet('status') ?: 'Semua status');

        $allManaged = (new UserModel())
            ->whereIn('role', self::MANAGED_ROLES)
            ->orderBy('user_code', 'ASC')
            ->findAll();

        $totalCount    = count($allManaged);
        $activeCount   = count(array_filter($allManaged, static fn($u) => $u['status'] === 'Aktif'));
        $inactiveCount = $totalCount - $activeCount;

        $needle   = strtolower($search);
        $filtered = array_values(array_filter($allManaged, static function ($u) use ($needle, $roleFilter, $statusFilter) {
            if ($needle !== '') {
                $haystack = strtolower($u['name'] . ' ' . $u['username'] . ' ' . $u['email']);
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }
            if ($roleFilter !== 'Semua peran' && $u['role'] !== $roleFilter) {
                return false;
            }
            if ($statusFilter !== 'Semua status' && $u['status'] !== $statusFilter) {
                return false;
            }
            return true;
        }));

        $formatted = array_map(static fn($u) => [
            'id'         => $u['user_code'],
            'name'       => $u['name'],
            'username'   => $u['username'],
            'email'      => $u['email'],
            'role'       => $u['role'],
            'status'     => $u['status'],
            'last_login' => ArenaRepository::formatDateTime($u['last_login_at']),
            'created_at' => ArenaRepository::formatDateTime($u['created_at']),
            'created_by' => $u['created_by'],
        ], $filtered);

        return view('manager/pengguna', [
            'title'         => 'Kelola Akun Pengguna - Manager',
            'activeTab'     => 'pengguna',
            'users'         => $formatted,
            'totalCount'    => $totalCount,
            'activeCount'   => $activeCount,
            'inactiveCount' => $inactiveCount,
            'search'        => $search,
            'roleFilter'    => $roleFilter,
            'statusFilter'  => $statusFilter,
            'managedRoles'  => self::MANAGED_ROLES,
        ]);
    }

    public function tambahPengguna()
    {
        return view('manager/pengguna_tambah', [
            'title'        => 'Tambah Akun Pengguna - Manager',
            'activeTab'    => 'pengguna',
            'managedRoles' => self::MANAGED_ROLES,
        ]);
    }

    public function storePengguna()
    {
        $actor    = session('current_user');
        $name     = trim((string) $this->request->getPost('name'));
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $role     = (string) $this->request->getPost('role');
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('confirm_password');

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Semua kolom wajib diisi.');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Format email tidak valid.');
        }
        if (! in_array($role, self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Peran tidak valid atau di luar kewenangan Manager.');
        }
        if (strlen($password) < 8 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/[0-9]/', $password)) {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Kata sandi sementara minimal 8 karakter dengan kombinasi huruf dan angka.');
        }
        if ($password !== $confirm) {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Konfirmasi kata sandi tidak cocok.');
        }

        $userModel = new UserModel();
        if ($userModel->where('username', $username)->first() !== null || $userModel->where('email', $email)->first() !== null) {
            return redirect()->to('/manager/pengguna/tambah')->withInput()->with('error', 'Username atau email sudah digunakan.');
        }

        $algo  = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $newId = $userModel->insert([
            'user_code'     => 'USR-TMP-' . bin2hex(random_bytes(4)),
            'name'          => $name,
            'username'      => $username,
            'email'         => $email,
            'phone'         => null,
            'password_hash' => password_hash($password, $algo),
            'role'          => $role,
            'status'        => 'Aktif',
            'created_by'    => $actor['name'] ?? 'Manager',
        ], true);
        $userCode = 'USR-' . str_pad((string) $newId, 2, '0', STR_PAD_LEFT);
        $userModel->update($newId, ['user_code' => $userCode]);

        AuditLogModel::record((int) $actor['db_id'], 'create_staff_user', 'user', $userCode, ['role' => $role]);

        return redirect()->to('/manager/pengguna')->with('success', 'Akun pengguna "' . $name . '" (' . $role . ') berhasil ditambahkan.');
    }

    public function editPengguna(string $id)
    {
        $row = (new UserModel())->findByCode($id);
        if (! $row || ! in_array($row['role'], self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna')->with('error', 'Akun pengguna tidak ditemukan atau berada di luar kewenangan Manager.');
        }

        $targetUser = [
            'id'         => $row['user_code'],
            'name'       => $row['name'],
            'username'   => $row['username'],
            'email'      => $row['email'],
            'role'       => $row['role'],
            'status'     => $row['status'],
            'created_at' => ArenaRepository::formatDateTime($row['created_at']),
            'created_by' => $row['created_by'],
            'last_login' => ArenaRepository::formatDateTime($row['last_login_at']),
        ];

        return view('manager/pengguna_edit', [
            'title'        => 'Edit Akun Pengguna - Manager',
            'activeTab'    => 'pengguna',
            'targetUser'   => $targetUser,
            'managedRoles' => self::MANAGED_ROLES,
        ]);
    }

    public function updatePengguna(string $id)
    {
        $actor     = session('current_user');
        $userModel = new UserModel();
        $row       = $userModel->findByCode($id);

        if (! $row || ! in_array($row['role'], self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna')->with('error', 'Akun pengguna tidak ditemukan atau berada di luar kewenangan Manager.');
        }

        $name     = trim((string) $this->request->getPost('name'));
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $role     = (string) $this->request->getPost('role');

        if ($name === '' || $username === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($role, self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna/edit/' . urlencode($id))->with('error', 'Data akun atau peran tidak valid.');
        }

        // Enforce username & email uniqueness excluding current record (F-18)
        $dupUser = $userModel->where('username', $username)->where('id !=', (int) $row['id'])->first();
        $dupMail = $userModel->where('email', $email)->where('id !=', (int) $row['id'])->first();
        if ($dupUser || $dupMail) {
            return redirect()->to('/manager/pengguna/edit/' . urlencode($id))->with('error', 'Username atau email sudah digunakan akun lain.');
        }

        $userModel->update((int) $row['id'], [
            'name'     => $name,
            'username' => $username,
            'email'    => $email,
            'role'     => $role,
        ]);

        AuditLogModel::record((int) $actor['db_id'], 'update_staff_user', 'user', $id, ['role' => $role]);

        return redirect()->to('/manager/pengguna')->with('success', 'Perubahan akun "' . $name . '" berhasil disimpan.');
    }

    public function togglePenggunaStatus(string $id)
    {
        $actor     = session('current_user');
        $userModel = new UserModel();
        $row       = $userModel->findByCode($id);

        if (! $row || ! in_array($row['role'], self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna')->with('error', 'Akun pengguna tidak ditemukan atau berada di luar kewenangan Manager.');
        }

        $newStatus = ($row['status'] === 'Aktif') ? 'Nonaktif' : 'Aktif';
        $userModel->update((int) $row['id'], ['status' => $newStatus]);

        AuditLogModel::record((int) $actor['db_id'], 'toggle_user_status', 'user', $id, ['status' => $newStatus]);

        return redirect()->to('/manager/pengguna/edit/' . urlencode($id))
            ->with('success', 'Status akun "' . $row['name'] . '" diubah menjadi ' . $newStatus . '.');
    }

    /**
     * Issue a single-use hashed password reset token (replaces hardcoded demo123 reset).
     */
    public function resetPenggunaPassword(string $id)
    {
        $actor     = session('current_user');
        $userModel = new UserModel();
        $row       = $userModel->findByCode($id);

        if (! $row || ! in_array($row['role'], self::MANAGED_ROLES, true)) {
            return redirect()->to('/manager/pengguna')->with('error', 'Akun pengguna tidak ditemukan atau berada di luar kewenangan Manager.');
        }

        $rawToken  = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        (new PasswordResetTokenModel())->insert([
            'user_id'    => (int) $row['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_by' => (int) $actor['db_id'],
            'created_at' => $now,
        ]);

        AuditLogModel::record((int) $actor['db_id'], 'issue_password_reset', 'user', $id, ['expires_at' => $expiresAt]);

        return redirect()->to('/manager/pengguna/edit/' . urlencode($id))
            ->with('success', 'Permintaan reset kata sandi untuk ' . $row['email'] . ' telah dicatat (token satu kali pakai berlaku 60 menit; password tidak direset ke nilai statis).');
    }

    /**
     * UI-12: Kelola Harga Tiket (UC-13 / FR-07).
     */
    public function harga()
    {
        return view('manager/harga', [
            'title'     => 'Kelola Harga Tiket - Manager',
            'activeTab' => 'harga',
            'prices'    => ArenaRepository::getActivePrices(),
        ]);
    }

    public function updateHarga()
    {
        $actor      = session('current_user');
        $rawWeekday = $this->request->getPost('weekday');
        $rawWeekend = $this->request->getPost('weekend');

        if (! is_numeric($rawWeekday) || ! is_numeric($rawWeekend) || (int) $rawWeekday < 10000 || (int) $rawWeekend < 10000) {
            return redirect()->to('/manager/harga')->with('error', 'Harga tiket Weekday dan Weekend harus berupa angka minimal Rp 10.000.');
        }

        $weekday = (int) $rawWeekday;
        $weekend = (int) $rawWeekend;

        $db  = ArenaRepository::db();
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $model = new TicketPriceModel();

        $db->transBegin();
        foreach (['Weekday' => $weekday, 'Weekend' => $weekend] as $cat => $price) {
            $db->table('ticket_prices')->where('category', $cat)->where('is_active', 1)->update(['is_active' => 0, 'updated_at' => $now]);
            $model->insert([
                'category'       => $cat,
                'price'          => $price,
                'effective_date' => $today,
                'is_active'      => 1,
                'updated_by'     => (int) $actor['db_id'],
            ]);
        }
        $db->transCommit();

        AuditLogModel::record((int) $actor['db_id'], 'update_prices', 'ticket_price', 'ALL', ['weekday' => $weekday, 'weekend' => $weekend]);

        return redirect()->to('/manager/harga')->with('success', 'Harga tiket Weekday dan Weekend berhasil diperbarui.');
    }

    /**
     * UI-13: Kelola Stok & Perlengkapan (UC-14 / FR-07).
     */
    public function inventaris()
    {
        return view('manager/inventaris', [
            'title'     => 'Kelola Stok & Perlengkapan - Manager',
            'activeTab' => 'inventaris',
            'inventory' => ArenaRepository::getInventory(),
        ]);
    }

    public function updateInventaris()
    {
        $db       = ArenaRepository::db();
        $actor    = session('current_user');
        $itemType = (string) $this->request->getPost('item_type');
        $shoeSize = (string) $this->request->getPost('shoe_size');
        $rawStock = $this->request->getPost('stock');

        if (! is_numeric($rawStock) || (int) $rawStock < 0) {
            return redirect()->to('/manager/inventaris')->with('error', 'Jumlah stok harus berupa angka non-negatif.');
        }
        $stock = (int) $rawStock;
        $now   = date('Y-m-d H:i:s');

        if ($itemType === 'Sepatu ice skate') {
            $shoe = $db->table('shoes')->where('size', $shoeSize)->get()->getRowArray();
            if (! $shoe) {
                return redirect()->to('/manager/inventaris')->with('error', 'Ukuran sepatu tidak ditemukan.');
            }
            $committed = (int) $shoe['borrowed_count'] + (int) ($shoe['reserved_count'] ?? 0);
            if ($stock < $committed) {
                return redirect()->to('/manager/inventaris')
                    ->with('error', 'Stok sepatu ukuran ' . $shoeSize . ' tidak boleh kurang dari jumlah yang sedang dipinjam/dipesan (' . $committed . ').');
            }
            $db->table('shoes')->where('id', (int) $shoe['id'])->update([
                'total_stock'         => $stock,
                'availability_status' => ($stock > $committed) ? 'Tersedia' : 'Habis',
                'updated_at'          => $now,
            ]);
            AuditLogModel::record((int) $actor['db_id'], 'update_shoe_stock', 'shoe', $shoeSize, ['stock' => $stock]);
            return redirect()->to('/manager/inventaris')->with('success', 'Stok sepatu ukuran ' . $shoeSize . ' diperbarui menjadi ' . $stock . '.');
        }

        foreach (['skating_aids', 'lockers', 'accessories'] as $table) {
            $item = $db->table($table)->where('name', $itemType)->get()->getRowArray();
            if ($item) {
                if ($table !== 'accessories') {
                    $alloc = (int) ($item['allocated_count'] ?? 0);
                    if ($stock < $alloc) {
                        return redirect()->to('/manager/inventaris')
                            ->with('error', 'Stok ' . $itemType . ' tidak boleh kurang dari jumlah yang sedang dialokasikan (' . $alloc . ').');
                    }
                }
                $updates = ['stock' => $stock, 'updated_at' => $now];
                if ($table !== 'accessories') {
                    $updates['availability_status'] = $stock > (int) ($item['allocated_count'] ?? 0) ? 'Tersedia' : 'Habis';
                }
                $db->table($table)->where('id', (int) $item['id'])->update($updates);
                AuditLogModel::record((int) $actor['db_id'], 'update_inventory_stock', $table, $itemType, ['stock' => $stock]);
                return redirect()->to('/manager/inventaris')->with('success', 'Stok ' . $itemType . ' diperbarui menjadi ' . $stock . '.');
            }
        }

        return redirect()->to('/manager/inventaris')->with('error', 'Item inventaris tidak ditemukan.');
    }

    /**
     * UI-14: Periksa & Verifikasi Laporan (UC-15, UC-16 / FR-08).
     */
    public function laporan()
    {
        $db     = ArenaRepository::db();
        $period = (string) ($this->request->getGet('periode') ?: 'Hari Ini');
        if (! in_array($period, self::ALLOWED_PERIODS, true)) {
            $period = 'Hari Ini';
        }
        $periodKey = ArenaRepository::getPeriodKey($period);

        $summary   = ArenaRepository::computeSummary($period);
        $analytics = ArenaRepository::getAnalyticsData($period);

        $vr = $db->table('report_verifications rv')
            ->select('rv.*, u.name AS verifier_name')
            ->join('users u', 'u.id = rv.verified_by', 'left')
            ->where('rv.period', $period)
            ->where('rv.period_key', $periodKey)
            ->get()->getRowArray();

        $verif = $vr ? [
            'status'      => $vr['status'],
            'verified_by' => $vr['verifier_name'],
            'verified_at' => ArenaRepository::formatDateTime($vr['verified_at']),
        ] : [
            'status'      => 'Menunggu Verifikasi',
            'verified_by' => null,
            'verified_at' => null,
        ];

        return view('manager/laporan', [
            'title'     => 'Periksa & Verifikasi Laporan - Manager',
            'activeTab' => 'laporan',
            'period'    => $period,
            'summary'   => $summary,
            'analytics' => $analytics,
            'verif'     => $verif,
        ]);
    }

    public function verifyLaporan()
    {
        $db     = ArenaRepository::db();
        $user   = session('current_user');
        $period = (string) ($this->request->getPost('periode') ?: 'Hari Ini');

        if (! in_array($period, self::ALLOWED_PERIODS, true)) {
            return redirect()->to('/manager/laporan')->with('error', 'Periode laporan tidak valid.');
        }

        $periodKey = ArenaRepository::getPeriodKey($period);
        $now       = date('Y-m-d H:i:s');

        $existing = $db->table('report_verifications')
            ->where('period', $period)
            ->where('period_key', $periodKey)
            ->get()->getRowArray();

        if ($existing) {
            $db->table('report_verifications')->where('id', (int) $existing['id'])->update([
                'status'      => 'Terverifikasi',
                'verified_by' => (int) $user['db_id'],
                'verified_at' => $now,
                'updated_at'  => $now,
            ]);
        } else {
            $db->table('report_verifications')->insert([
                'period'      => $period,
                'period_key'  => $periodKey,
                'status'      => 'Terverifikasi',
                'verified_by' => (int) $user['db_id'],
                'verified_at' => $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        AuditLogModel::record((int) $user['db_id'], 'verify_report', 'report_verification', $period . ':' . $periodKey);

        return redirect()->to('/manager/laporan?periode=' . urlencode($period))
            ->with('success', 'Laporan periode "' . $period . '" berhasil diverifikasi.');
    }
}
