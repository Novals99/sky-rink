<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketPriceModel extends Model
{
    protected $table         = 'ticket_prices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'category', 'price', 'effective_date', 'is_active', 'updated_by',
    ];

    public function getActivePrices(): array
    {
        $rows = $this->where('is_active', 1)->orderBy('effective_date', 'DESC')->findAll();
        $out  = ['Weekday' => 125000, 'Weekend' => 160000];
        $seen = [];
        foreach ($rows as $row) {
            if (! isset($seen[$row['category']])) {
                $out[$row['category']]  = (int) $row['price'];
                $seen[$row['category']] = true;
            }
        }
        return $out;
    }

    public function getActivePriceRow(string $category): ?array
    {
        return $this->where('category', $category)
            ->where('is_active', 1)
            ->orderBy('effective_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->first();
    }
}
