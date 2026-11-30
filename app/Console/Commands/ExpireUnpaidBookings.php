<?php

namespace App\Console\Commands;

use App\Services\CounselingService;
use Illuminate\Console\Command;

/** Frees time slots of bookings whose payment deadline passed (scheduled every 5 minutes). */
class ExpireUnpaidBookings extends Command
{
    protected $signature = 'counseling:expire-unpaid';

    protected $description = 'Expire counseling bookings that were not paid in time';

    public function handle(CounselingService $counseling): int
    {
        $this->info('Booking kedaluwarsa: '.$counseling->expireUnpaid());

        return self::SUCCESS;
    }
}
