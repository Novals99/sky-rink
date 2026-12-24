<?php

namespace App\Models;

use CodeIgniter\Model;

class AccessoryModel extends Model
{
    protected $table         = 'accessories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'accessory_code', 'name', 'price', 'stock', 'is_active',
    ];
}
