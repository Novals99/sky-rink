<?php

namespace App\Commands;

use App\Services\ArenaService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpireReservations extends BaseCommand
{
    protected $group       = 'SkyRink';
    protected $name        = 'skyrink:expire-reservations';
    protected $description = 'Cancel expired unpaid reservations and release their session quota & unconsumed inventory.';

    public function run(array $params)
    {
        $count = ArenaService::expirePendingOrders();
        CLI::write("Expired {$count} unpaid reservation(s).", $count > 0 ? 'yellow' : 'green');
    }
}
