<?php

namespace App\Models;

use CodeIgniter\Model;

class LockerModel extends Model
{
    protected $table         = 'lockers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'locker_code', 'name', 'price', 'stock', 'allocated_count', 'availability_status',
    ];
}
