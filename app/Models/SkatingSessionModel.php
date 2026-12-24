<?php

namespace App\Models;

use CodeIgniter\Model;

class SkatingSessionModel extends Model
{
    protected $table         = 'skating_sessions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'session_code', 'name', 'start_time', 'end_time',
        'time_label', 'default_quota', 'shift', 'is_active',
    ];
}
