<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketModel extends Model
{
    protected $table         = 'tickets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'ticket_code', 'order_detail_id', 'qr_token', 'status',
        'issued_at', 'validated_at', 'validated_by',
    ];
}
