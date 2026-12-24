<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_code', 'name', 'username', 'email', 'phone',
        'password_hash', 'role', 'status', 'last_login_at', 'created_by',
    ];

    public function findByIdentifier(string $identifier): ?array
    {
        $needle = trim($identifier);
        if ($needle === '') {
            return null;
        }

        return $this->groupStart()
            ->where('username', $needle)
            ->orWhere('email', $needle)
            ->groupEnd()
            ->first();
    }

    public function findByCode(string $code): ?array
    {
        return $this->where('user_code', $code)->first();
    }
}
