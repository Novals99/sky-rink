<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderDetailModel extends Model
{
    protected $table         = 'order_details';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'skating_session_id', 'session_slot_id', 'ticket_price_id',
        'ticket_category', 'qty', 'unit_price', 'subtotal', 'requested_shoe_size',
    ];
}
