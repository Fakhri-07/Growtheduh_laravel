<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

/**
 * Housekeeping for Premium periods (scheduled hourly in routes/console.php):
 * marks ended periods "expired" and sends expiry reminders. Access is
 * enforced in real time regardless — this only updates records and notifies.
 */
class ProcessMemberships extends Command
{
    protected $signature = 'membership:process';

    protected $description = 'Expire ended Premium memberships and send expiry reminders';

    public function handle(MembershipService $memberships): int
    {
        $expired = $memberships->expireDue();
        $reminded = $memberships->sendExpiryReminders();

        $this->info("Membership berakhir: {$expired}. Pengingat terkirim: {$reminded}.");

        return self::SUCCESS;
    }
}
