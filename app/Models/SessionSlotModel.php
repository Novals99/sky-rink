<?php

namespace App\Models;

use CodeIgniter\Model;

class SessionSlotModel extends Model
{
    protected $table         = 'session_slots';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'skating_session_id', 'slot_date', 'quota', 'filled', 'status',
    ];
}
