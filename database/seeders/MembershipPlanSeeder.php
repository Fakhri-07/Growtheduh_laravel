<?php

namespace Database\Seeders;

use App\Enums\Membership\BenefitType;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

/**
 * Starting membership plans:  php artisan db:seed --class=MembershipPlanSeeder
 *
 * Only creates what is missing (firstOrCreate) — never overwrites what an
 * admin changed. Prices are left empty ("Hubungi admin") on purpose: set
 * real prices in Admin → Membership → Paket membership.
 */
class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        MembershipPlan::query()->firstOrCreate(['slug' => 'premium-bulanan'], [
            'name' => 'Premium Bulanan',
            'description' => 'Akses manfaat Premium selama 30 hari.',
            'price' => null,
            'duration_days' => 30,
            'membership_level' => 'premium',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        MembershipPlan::query()->firstOrCreate(['slug' => 'premium-tahunan'], [
            'name' => 'Premium Tahunan',
            'description' => 'Akses manfaat Premium selama 365 hari.',
            'price' => null,
            'duration_days' => 365,
            'membership_level' => 'premium',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Applies to every Premium plan (membership_plan_id null).
        MembershipBenefit::query()->firstOrCreate(
            ['benefit_type' => BenefitType::ExclusiveContent->value, 'membership_plan_id' => null],
            ['name' => 'Materi edukasi eksklusif', 'description' => 'Baca lengkap artikel bertanda Premium.', 'is_active' => true, 'sort_order' => 1],
        );
    }
}
