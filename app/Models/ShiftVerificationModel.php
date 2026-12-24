<?php

namespace App\Models;

use CodeIgniter\Model;

class ShiftVerificationModel extends Model
{
    protected $table         = 'shift_verifications';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'verification_date', 'shift', 'status',
        'tx_count_snapshot', 'tx_total_snapshot', 'pending_count_snapshot',
        'warning_acknowledged', 'verified_by', 'verified_at',
    ];
}
