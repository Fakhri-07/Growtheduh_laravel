<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expire ended Premium memberships + send expiry reminders.
// Needs the scheduler: cron "* * * * * php artisan schedule:run" (see DEPLOY-CPANEL.md).
Schedule::command('membership:process')->hourly()->withoutOverlapping();

// Unpaid counseling bookings past their payment deadline release their slot.
Schedule::command('counseling:expire-unpaid')->everyFiveMinutes()->withoutOverlapping();
