<?php

namespace App\Models;

use CodeIgniter\Model;

class SkatingAidModel extends Model
{
    protected $table         = 'skating_aids';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'aid_code', 'name', 'description', 'price', 'stock', 'allocated_count', 'availability_status',
    ];
}
