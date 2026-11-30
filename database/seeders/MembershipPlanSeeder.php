<?php

namespace Database\Seeders;

use App\Enums\Membership\BenefitType;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

/**
 * Starting membership plans:  php artisan db:seed --class=MembershipPlanSeeder
 *
 * Only fills what is missing — never overwrites an admin's changes.
 * "Premium Bulanan" starts at Rp367.000 including 11% PPN for 30 days
 * (change it in Admin → Membership → Paket membership). The yearly plan
 * starts without a price (not purchasable until an admin sets one).
 */
class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        $monthly = MembershipPlan::query()->firstOrCreate(['slug' => 'premium-bulanan'], [
            'name' => 'Premium Bulanan',
            'description' => 'Akses manfaat Premium selama 30 hari. Pembayaran sekali, tanpa perpanjangan otomatis.',
            'price' => 367000,
            'price_includes_tax' => true,
            'tax_rate' => 11,
            'duration_days' => 30,
            'membership_level' => 'premium',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        if ($monthly->price === null) { // created earlier without a price
            $monthly->update(['price' => 367000, 'price_includes_tax' => true, 'tax_rate' => 11]);
        }

        MembershipPlan::query()->firstOrCreate(['slug' => 'premium-tahunan'], [
            'name' => 'Premium Tahunan',
            'description' => 'Akses manfaat Premium selama 365 hari.',
            'price' => null,
            'price_includes_tax' => true,
            'tax_rate' => 11,
            'duration_days' => 365,
            'membership_level' => 'premium',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        MembershipBenefit::query()->firstOrCreate(
            ['benefit_type' => BenefitType::ExclusiveContent->value, 'membership_plan_id' => null],
            ['name' => 'Materi edukasi eksklusif', 'description' => 'Baca lengkap artikel bertanda Premium.', 'is_active' => true, 'sort_order' => 1],
        );
    }
}
