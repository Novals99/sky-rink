<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Models\AuditLogModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function index()
    {
        $user = session('current_user');
        if ($user) {
            return redirect()->to(ArenaRepository::roleHomeRoute($user['role']));
        }

        return redirect()->to('/login');
    }

    /**
     * UI-01: Login Customer.
     */
    public function loginCustomer()
    {
        if (session('current_user')) {
            return redirect()->to(ArenaRepository::roleHomeRoute(session('current_user')['role']));
        }

        return view('auth/login', [
            'title' => 'Login Customer - Skyrink Ice Skating Arena',
        ]);
    }

    /**
     * UI-01: Login Internal Staff (Kasir, Rink Operator, SPV Operasional, Manager, Owner).
     */
    public function loginInternal()
    {
        if (session('current_user')) {
            return redirect()->to(ArenaRepository::roleHomeRoute(session('current_user')['role']));
        }

        return view('auth/login_internal', [
            'title' => 'Login Sistem Skyrink - Ice Skating Arena',
        ]);
    }

    /**
     * Process login with password_verify(), portal role enforcement, and session regeneration.
     */
    public function attemptLogin()
    {
        $identifier   = trim((string) $this->request->getPost('username'));
        $password     = (string) $this->request->getPost('password');
        $loginType    = (string) $this->request->getPost('login_type');
        $redirectBack = ($loginType === 'internal') ? '/login/internal' : '/login';

        if ($identifier === '' || $password === '') {
            return redirect()->to($redirectBack)->withInput()->with('error', 'Username/Email dan Password wajib diisi.');
        }

        // Basic login throttling per IP+identifier (10 attempts per 60 seconds)
        $throttler = service('throttler');
        $key       = 'login_' . sha1($this->request->getIPAddress() . '|' . strtolower($identifier));
        if ($throttler->check($key, 10, MINUTE) === false) {
            return redirect()->to($redirectBack)->withInput()->with('error', 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.');
        }

        $userModel = new UserModel();
        $user      = $userModel->findByIdentifier($identifier);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            AuditLogModel::record(null, 'login_failed', 'user', $identifier, ['portal' => $loginType]);
            return redirect()->to($redirectBack)->withInput()->with('error', 'Username/Email atau Password tidak sesuai.');
        }

        if ($user['status'] !== 'Aktif') {
            AuditLogModel::record((int) $user['id'], 'login_blocked_inactive', 'user', $user['user_code']);
            return redirect()->to($redirectBack)->withInput()->with('error', 'Akun ini sedang Nonaktif. Silakan hubungi Manager.');
        }

        // Enforce portal separation (F-20)
        if ($loginType === 'customer' && $user['role'] !== 'Customer') {
            return redirect()->to('/login')->withInput()->with('error', 'Akun staf internal harus masuk melalui portal Login Staf Internal.');
        }
        if ($loginType === 'internal' && $user['role'] === 'Customer') {
            return redirect()->to('/login/internal')->withInput()->with('error', 'Akun Customer harus masuk melalui portal Login Customer.');
        }

        // Rehash password transparently if algorithm upgraded
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $updates = ['last_login_at' => date('Y-m-d H:i:s')];
        if (password_needs_rehash($user['password_hash'], $algo)) {
            $updates['password_hash'] = password_hash($password, $algo);
        }
        $userModel->update((int) $user['id'], $updates);

        // Mitigate session fixation (F-04): rotate session ID and destroy old session
        session()->regenerate(true);

        session()->set('current_user', [
            'db_id'    => (int) $user['id'],
            'id'       => $user['user_code'],
            'name'     => $user['name'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'role'     => $user['role'],
        ]);

        AuditLogModel::record((int) $user['id'], 'login_success', 'user', $user['user_code'], ['role' => $user['role']]);

        return redirect()->to(ArenaRepository::roleHomeRoute($user['role']))
            ->with('success', 'Selamat datang, ' . $user['name'] . ' (' . $user['role'] . ').');
    }

    /**
     * UI-01: Registrasi Customer (UC-01 / FR-01).
     */
    public function register()
    {
        if (session('current_user')) {
            return redirect()->to(ArenaRepository::roleHomeRoute(session('current_user')['role']));
        }

        return view('auth/register', [
            'title' => 'Registrasi Customer - Skyrink Ice Skating Arena',
        ]);
    }

    /**
     * Process Customer registration with strong hashing & strict validation.
     */
    public function attemptRegister()
    {
        $name     = trim((string) $this->request->getPost('name'));
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('confirm_password');
        $phone    = trim((string) $this->request->getPost('phone'));

        if ($name === '' || $email === '' || $password === '' || $confirm === '' || $phone === '') {
            return redirect()->to('/register')->withInput()->with('error', 'Semua kolom registrasi wajib diisi.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/register')->withInput()->with('error', 'Format email tidak valid.');
        }

        if (! preg_match('/^[0-9+\-\s]{9,20}$/', $phone)) {
            return redirect()->to('/register')->withInput()->with('error', 'Nomor telepon tidak valid (minimal 9 digit angka).');
        }

        if (strlen($password) < 8 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/[0-9]/', $password)) {
            return redirect()->to('/register')->withInput()->with('error', 'Password minimal 8 karakter dan mengandung kombinasi huruf serta angka.');
        }

        if ($password !== $confirm) {
            return redirect()->to('/register')->withInput()->with('error', 'Konfirmasi password tidak cocok.');
        }

        $userModel = new UserModel();
        if ($userModel->where('email', $email)->first() !== null) {
            return redirect()->to('/register')->withInput()->with('error', 'Email sudah terdaftar. Silakan gunakan email lain atau login.');
        }

        $db = ArenaRepository::db();
        $db->transStart();

        $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0])) ?: 'customer';
        $username     = $baseUsername;
        $suffix       = 1;
        while ($userModel->where('username', $username)->first() !== null) {
            $suffix++;
            $username = $baseUsername . '.' . $suffix;
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $tempCode = 'USR-TMP-' . bin2hex(random_bytes(4));
        $newId = $userModel->insert([
            'user_code'     => $tempCode,
            'name'          => $name,
            'username'      => $username,
            'email'         => $email,
            'phone'         => $phone,
            'password_hash' => password_hash($password, $algo),
            'role'          => 'Customer',
            'status'        => 'Aktif',
            'created_by'    => 'Registrasi Mandiri',
        ], true);

        $userCode = 'USR-' . str_pad((string) $newId, 2, '0', STR_PAD_LEFT);
        $userModel->update($newId, ['user_code' => $userCode]);
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/register')->withInput()->with('error', 'Gagal menyimpan akun. Silakan coba kembali.');
        }

        AuditLogModel::record((int) $newId, 'register_customer', 'user', $userCode);

        return redirect()->to('/register')
            ->with('register_success', true)
            ->with('registered_email', $email)
            ->with('registered_username', $username);
    }

    /**
     * POST-only CSRF-protected logout with full session destruction.
     */
    public function logout()
    {
        $user   = session('current_user');
        $role   = $user['role'] ?? 'Customer';
        $userId = isset($user['db_id']) ? (int) $user['db_id'] : null;

        if ($userId) {
            AuditLogModel::record($userId, 'logout', 'user', $user['id'] ?? null);
        }

        session()->destroy();

        $target = ($role === 'Customer') ? '/login' : '/login/internal';
        return redirect()->to($target)->with('success', 'Anda telah keluar dari sistem.');
    }
}
