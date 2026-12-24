<?php

namespace App\Models;

use CodeIgniter\Model;

class LockerRentalModel extends Model
{
    protected $table         = 'locker_rentals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'order_detail_id', 'locker_id', 'qty', 'unit_price', 'subtotal',
        'started_at', 'ended_at', 'status',
    ];
}
