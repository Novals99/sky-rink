<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportVerificationModel extends Model
{
    protected $table         = 'report_verifications';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'period', 'period_key', 'status', 'verified_by', 'verified_at',
    ];
}
