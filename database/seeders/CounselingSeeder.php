<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Makes counseling services bookable with the default session price
 * (Rp225.000, from Admin → Pengaturan situs):
 *   php artisan db:seed --class=CounselingSeeder
 *
 * Only services whose slug contains "konseling" and that have no price yet
 * are touched; admin edits are never overwritten.
 */
class CounselingSeeder extends Seeder
{
    public function run(): void
    {
        $price = (float) (SiteSetting::current()->default_session_price ?? 225000);

        Service::query()->where('slug', 'like', '%konseling%')->whereNull('price_per_session')->get()
            ->each(fn (Service $service) => $service->update([
                'is_bookable' => true,
                'price_per_session' => $price,
                'session_duration_minutes' => 60,
                'max_sessions' => 4,
            ]));
    }
}
