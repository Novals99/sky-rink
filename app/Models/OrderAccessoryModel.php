<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderAccessoryModel extends Model
{
    protected $table         = 'order_accessories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'accessory_id', 'qty', 'unit_price', 'subtotal',
    ];
}
