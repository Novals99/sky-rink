<?php

namespace App\Models;

use CodeIgniter\Model;

class ShoeRentalModel extends Model
{
    protected $table         = 'shoe_rentals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'rental_code', 'shoe_id', 'ticket_id', 'operator_id',
        'customer_name', 'shoe_unit_code', 'borrowed_at', 'returned_at', 'status',
    ];
}
