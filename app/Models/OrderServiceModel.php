<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderServiceModel extends Model
{
    protected $table         = 'order_services';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'order_detail_id', 'skating_aid_id', 'qty', 'unit_price', 'subtotal', 'status',
    ];
}
