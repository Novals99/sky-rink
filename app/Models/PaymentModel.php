<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'payment_code', 'order_id', 'method', 'amount',
        'status', 'paid_at', 'confirmed_by', 'notes',
    ];
}
