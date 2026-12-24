<?php

namespace App\Models;

use CodeIgniter\Model;

class ShoeModel extends Model
{
    protected $table         = 'shoes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'shoe_code', 'size', 'condition_status', 'total_stock',
        'borrowed_count', 'reserved_count', 'availability_status',
    ];
}
