<?php

namespace App\Commands;

use App\Services\ReservationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpirePendingBookings extends BaseCommand
{
    protected $group = 'bookings';
    protected $name = 'bookings:expire-pending';
    protected $description = 'Expire unpaid reservation holds past their payment deadline and reconcile PayMongo.';
    protected $usage = 'bookings:expire-pending [--no-reconcile]';
    protected $options = [
        '--no-reconcile' => 'Skip PayMongo verification (used by page requests).',
    ];

    public function run(array $params)
    {
        $reconcile = ! array_key_exists('no-reconcile', $params);

        $stats = (new ReservationService())->expireDueHolds($reconcile);

        CLI::write(sprintf(
            'Expired: %d  Reconciled payments: %d  Kept for retry: %d',
            $stats['expired'],
            $stats['reconciled'],
            $stats['skipped']
        ), 'green');

        log_message('info', 'bookings:expire-pending {stats}', $stats);
    }
}
