<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_code', 'user_id', 'customer_name', 'source',
        'order_date', 'shift', 'total_amount', 'status',
        'expires_at', 'quota_reserved_at', 'quota_released_at',
        'inventory_deducted_at', 'inventory_restored_at',
        'cancelled_at', 'cancelled_by', 'created_by',
    ];
}
