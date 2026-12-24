<?php

namespace App\Filters;

use App\Libraries\ArenaRepository;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sessionUser = session('current_user');

        if (! $sessionUser || empty($sessionUser['db_id'])) {
            return redirect()->to('/login')->with('error', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
        }

        // Always verify live user status & role from database (prevents stale session privileges)
        $freshUser = (new UserModel())->find((int) $sessionUser['db_id']);
        if (! $freshUser || $freshUser['status'] !== 'Aktif') {
            session()->destroy();
            return redirect()->to('/login')->with('error', 'Akun Anda berstatus Nonaktif atau tidak ditemukan. Hubungi Manager.');
        }

        // Keep session role synced with DB in case Manager changed it
        if ($freshUser['role'] !== ($sessionUser['role'] ?? '')) {
            session()->set('current_user', [
                'db_id'    => (int) $freshUser['id'],
                'id'       => $freshUser['user_code'],
                'name'     => $freshUser['name'],
                'username' => $freshUser['username'],
                'email'    => $freshUser['email'],
                'role'     => $freshUser['role'],
            ]);
        }

        if (! empty($arguments)) {
            $allowedRoles = $arguments;
            if (! in_array($freshUser['role'], $allowedRoles, true)) {
                $home = ArenaRepository::roleHomeRoute($freshUser['role']);
                return redirect()->to($home)->with('error', 'Akses ditolak: peran "' . $freshUser['role'] . '" tidak memiliki izin untuk halaman tersebut.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing required
    }
}
