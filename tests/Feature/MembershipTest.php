<?php

namespace Tests\Feature;

use App\Enums\Membership\ActivationType;
use App\Enums\Membership\BenefitType;
use App\Enums\Membership\MembershipLevel;
use App\Enums\Membership\RequestStatus;
use App\Enums\Membership\SubscriptionStatus;
use App\Enums\Payments\TransactionStatus;
use App\Filament\Resources\Membership\MembershipPlanResource\Pages\CreateMembershipPlan;
use App\Filament\Resources\Membership\MembershipPlanResource\Pages\EditMembershipPlan;
use App\Filament\Resources\Membership\MembershipRequestResource\Pages\ListMembershipRequests;
use App\Filament\Resources\Membership\SubscriptionResource\Pages\ListSubscriptions;
use App\Models\Article;
use App\Models\FinancialActivityLog;
use App\Models\MembershipActivityLog;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\MembershipNotification;
use App\Services\MembershipException;
use App\Services\MembershipService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MembershipPlanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private MembershipService $service;

    private User $patient;

    private User $admin;

    private MembershipPlan $monthly;

    private MembershipPlan $yearly;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed(ContentSeeder::class);
        $this->seed(MembershipPlanSeeder::class);
        $this->service = app(MembershipService::class);
        $this->patient = User::factory()->patient()->create(['password' => 'Patient123!']);
        $this->admin = User::factory()->admin()->create();
        $this->monthly = MembershipPlan::query()->where('slug', 'premium-bulanan')->sole();
        $this->yearly = MembershipPlan::query()->where('slug', 'premium-tahunan')->sole();
    }

    /** Subscribe → payment page → "Bayar Sekarang". */
    private function buy(User $patient, MembershipPlan $plan): Transaction
    {
        $this->actingAs($patient)->post('/pasien/membership/beli', ['membership_plan_id' => $plan->id])->assertRedirect();
        $tx = $patient->transactions()->latest('id')->firstOrFail();
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar")->assertRedirect(route('patient.payments.show', $tx));

        return $tx->fresh();
    }

    // ------------------------------------------------------------ registration

    public function test_new_patient_is_free_and_cannot_self_assign_premium(): void
    {
        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@example.com', 'phone' => '081234567890',
            'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'terms' => '1',
            'membership_level' => 'premium', 'subscription' => '1']);
        $new = User::query()->where('email', 'baru@example.com')->sole();

        $this->assertSame(MembershipLevel::Free, $this->service->level($new));
        $this->assertSame(0, Subscription::query()->count());
        $this->get('/pasien/membership')->assertOk()->assertSee('Free Member')->assertSee('Rp367.000');
    }

    // ------------------------------------------------------ purchase (simulated)

    public function test_purchase_activates_premium_immediately_with_price_and_duration_from_database(): void
    {
        $this->monthly->update(['price' => 400000, 'duration_days' => 90]);

        $this->actingAs($this->patient)->get('/pasien/membership')->assertSee('Rp400.000')->assertSee('Sudah termasuk PPN 11%');
        $this->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id]);
        $tx = Transaction::query()->sole();
        $this->assertSame(TransactionStatus::Pending, $tx->status);
        $this->assertFalse($this->service->isPremium($this->patient)); // not before paying

        $this->get("/pasien/pembayaran/{$tx->reference}")->assertOk()
            ->assertSee('SIMULASI PEMBAYARAN')->assertSee('Bayar Sekarang')->assertSee('Rp400.000');
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar")->assertSessionHas('status');

        $tx->refresh();
        $this->assertSame(TransactionStatus::Paid, $tx->status);
        $this->assertTrue($tx->is_simulated);
        $sub = Subscription::query()->sole();
        $this->assertSame($sub->id, $tx->subscription_id);
        $this->assertSame(ActivationType::Purchase, $sub->activation_type);
        $this->assertNull($sub->activated_by); // no admin approval
        $this->assertSame('400000.00', (string) $sub->amount);
        $this->assertEqualsWithDelta(90, $sub->starts_at->diffInDays($sub->ends_at), 0.01);
        $this->assertTrue($this->service->isPremium($this->patient));
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'activated');

        $this->get("/pasien/pembayaran/{$tx->reference}")->assertSee('Simulasi pembayaran berhasil');
        $this->get('/pasien/dashboard')->assertSee('Premium Member');
    }

    public function test_vat_inclusive_price_is_split_not_added_twice(): void
    {
        $b = $this->monthly->priceBreakdown(); // Rp367.000 incl. 11%
        $this->assertSame(367000.0, $b['total']);
        $this->assertSame(330630.63, $b['base']);
        $this->assertSame(36369.37, $b['tax']);
        $this->assertSame($b['total'], round($b['base'] + $b['tax'], 2));

        $exclusive = MembershipPlan::taxBreakdown(100000, 11, false);
        $this->assertSame(111000.0, $exclusive['total']);

        $tx = $this->buy($this->patient, $this->monthly);
        $this->assertSame('367000.00', (string) $tx->total);
        $this->assertSame('36369.37', (string) $tx->tax_amount);
        $this->assertTrue($tx->tax_included);
    }

    public function test_repeated_pay_clicks_create_one_subscription(): void
    {
        $tx = $this->buy($this->patient, $this->monthly);
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar");
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar");
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, Transaction::query()->count());

        // Clicking "Langganan" twice before paying reuses the open transaction.
        $this->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id]);
        $this->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id]);
        $this->assertSame(1, Transaction::query()->where('status', 'pending')->count());
    }

    public function test_unpriced_or_inactive_plans_cannot_be_bought(): void
    {
        $this->actingAs($this->patient)->post('/pasien/membership/beli', ['membership_plan_id' => $this->yearly->id])
            ->assertSessionHasErrors('membership_plan_id'); // no price yet
        $this->monthly->update(['is_active' => false]);
        $this->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id])->assertSessionHasErrors('membership_plan_id');
        $this->post('/pasien/membership/beli', ['membership_plan_id' => 99999])->assertSessionHasErrors('membership_plan_id');
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_subscription_keeps_price_snapshot_after_plan_changes(): void
    {
        $tx = $this->buy($this->patient, $this->monthly);
        $this->monthly->update(['name' => 'Nama Baru', 'price' => 999000, 'duration_days' => 10]);

        $sub = $tx->subscription->fresh();
        $this->assertSame('Premium Bulanan', $sub->planName());
        $this->assertSame('367000.00', (string) $sub->amount);
        $this->assertSame('367000.00', (string) $tx->fresh()->total);
        $this->assertEqualsWithDelta(30, $sub->starts_at->diffInDays($sub->ends_at), 0.01);
    }

    public function test_renewal_before_expiry_extends_from_current_end(): void
    {
        $first = $this->buy($this->patient, $this->monthly)->subscription;
        $this->travel(10)->days();
        $second = $this->buy($this->patient, $this->monthly)->subscription;

        $this->assertEquals($first->ends_at->toDateTimeString(), $second->starts_at->toDateTimeString());
        $this->assertEqualsWithDelta(30, $second->starts_at->diffInDays($second->ends_at), 0.01);
        $this->assertSame(2, Subscription::query()->count());
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'renewed');
    }

    public function test_expiry_revokes_premium_and_renewal_after_expiry_starts_now(): void
    {
        $article = Article::query()->create(['slug' => 'eksklusif', 'title' => 'Materi Eksklusif', 'excerpt' => 'Ringkasan.',
            'content' => 'ISI RAHASIA PREMIUM', 'status' => 'published', 'published_at' => now()->subHour()]);
        $article->forceFill(['is_premium' => true])->save();

        $sub = $this->buy($this->patient, $this->monthly)->subscription;
        $this->get('/artikel/eksklusif')->assertSee('ISI RAHASIA PREMIUM');

        $this->travelTo($sub->ends_at->copy()->addMinute());
        $this->assertFalse($this->service->isPremium($this->patient)); // before the job runs
        $this->get('/artikel/eksklusif')->assertDontSee('ISI RAHASIA PREMIUM');
        $this->get('/pasien/membership')->assertSee('Membership berakhir')->assertSee('Perpanjang');

        $this->artisan('membership:process')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $sub->fresh()->status);

        $renewal = $this->buy($this->patient, $this->monthly)->subscription;
        $this->assertTrue($renewal->starts_at->isSameMinute(now()));
        $this->assertTrue($this->service->isPremium($this->patient));
        $this->assertSame(2, Subscription::query()->count()); // history kept
    }

    public function test_expiry_reminders_are_sent_once_per_mark(): void
    {
        $sub = $this->buy($this->patient, $this->monthly)->subscription;
        $this->travelTo($sub->ends_at->copy()->subDays(6));
        $this->assertSame(1, $this->service->sendExpiryReminders([7, 3]));
        $this->assertSame(0, $this->service->sendExpiryReminders([7, 3]));
        $this->travelTo($sub->ends_at->copy()->subDays(2));
        $this->assertSame(1, $this->service->sendExpiryReminders([7, 3]));
    }

    // ------------------------------------------------------------------ admin

    public function test_admin_configures_plans_and_changes_are_logged(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(CreateMembershipPlan::class)
            ->fillForm(['name' => 'Premium Triwulan', 'slug' => 'premium-triwulan', 'price' => 900000, 'price_includes_tax' => true, 'tax_rate' => 11, 'duration_days' => 90, 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $plan = MembershipPlan::query()->where('slug', 'premium-triwulan')->sole();

        Livewire::test(EditMembershipPlan::class, ['record' => $plan->getRouteKey()])
            ->fillForm(['price' => 950000, 'duration_days' => 180, 'tax_rate' => 12])->call('save')->assertHasNoFormErrors();
        $plan->refresh();
        $this->assertSame(180, $plan->duration_days);
        $this->assertSame('12.00', (string) $plan->tax_rate);
        $log = FinancialActivityLog::query()->where('action', 'membershipplan_updated')->latest('id')->firstOrFail();
        $this->assertSame($this->admin->id, $log->admin_id);
        $this->assertEquals('900000.00', $log->previous_values['price']);

        foreach (['/admin/membership/membership-plans', '/admin/membership/subscriptions', '/admin/membership/membership-benefits',
            '/admin/membership/membership-activity-logs', '/admin/membership/membership-requests', '/admin'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_grants_adjusts_and_revokes_premium_with_audit(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListSubscriptions::class)->callAction('grant', data: [
            'user_id' => $this->patient->id, 'membership_plan_id' => $this->monthly->id,
            'activation_type' => ActivationType::ComplimentaryGrant->value,
            'starts_at' => now()->toDateTimeString(), 'duration_days' => 14, 'reason' => 'Komplimen peluncuran',
        ])->assertHasNoFormErrors();

        $sub = Subscription::query()->sole();
        $this->assertSame(ActivationType::ComplimentaryGrant, $sub->activation_type);
        $this->assertSame($this->admin->id, $sub->activated_by);
        $this->assertSame(0, Transaction::query()->count()); // a grant is not a purchase

        Livewire::test(ListSubscriptions::class)->callAction(TestAction::make('adjust')->table($sub),
            data: ['ends_at' => now()->addDays(40)->toDateTimeString(), 'reason' => 'Kompensasi gangguan']);
        $this->assertTrue($sub->fresh()->ends_at->isSameDay(now()->addDays(40)));

        Livewire::test(ListSubscriptions::class)->callAction(TestAction::make('cancel')->table($sub), data: ['reason' => 'Uji pencabutan']);
        $this->assertSame(SubscriptionStatus::Cancelled, $sub->fresh()->status);
        $this->assertFalse($this->service->isPremium($this->patient));

        foreach (['subscription_activated', 'subscription_end_adjusted', 'subscription_cancelled'] as $action) {
            $this->assertTrue(MembershipActivityLog::query()->where('action', $action)->where('admin_id', $this->admin->id)->exists(), $action);
        }

        // Grants can never be recorded as purchases, and need a reason.
        foreach ([fn () => $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::Purchase, 'x'),
            fn () => $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, ' '),
            fn () => $this->service->grant($this->patient, $this->monthly, $this->patient, ActivationType::AdminGrant, 'bukan admin')] as $call) {
            try {
                $call();
                $this->fail('Grant should be refused.');
            } catch (MembershipException) {
            }
        }
    }

    public function test_legacy_requests_can_still_be_approved_by_admin(): void
    {
        $request = $this->service->requestUpgrade($this->patient, $this->monthly);
        $this->actingAs($this->admin);
        Livewire::test(ListMembershipRequests::class)->callAction(TestAction::make('approve')->table($request));

        $this->assertSame(RequestStatus::Approved, $request->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->expectException(MembershipException::class);
        $this->service->approve($request, $this->admin); // never twice
    }

    // --------------------------------------------------------------- security

    public function test_patient_cannot_pay_or_view_other_patients_transactions(): void
    {
        $other = User::factory()->patient()->create();
        $this->actingAs($other)->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id]);
        $tx = Transaction::query()->sole();

        $this->actingAs($this->patient)->get("/pasien/pembayaran/{$tx->reference}")->assertNotFound();
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar")->assertNotFound();
        $this->post("/pasien/pembayaran/{$tx->reference}/batal")->assertNotFound();
        $this->assertSame(TransactionStatus::Pending, $tx->fresh()->status);
        $this->get('/pasien/transaksi')->assertOk()->assertDontSee($tx->reference);
    }

    public function test_patient_cannot_set_status_price_or_level_through_requests(): void
    {
        $this->actingAs($this->patient)->post('/pasien/membership/beli', [
            'membership_plan_id' => $this->monthly->id, 'price' => 1, 'total' => 1, 'status' => 'paid', 'membership_level' => 'premium',
        ]);
        $tx = Transaction::query()->sole();
        $this->assertSame('367000.00', (string) $tx->total);
        $this->assertSame(TransactionStatus::Pending, $tx->status);
        $this->assertFalse($this->service->isPremium($this->patient));

        $this->post("/pasien/pembayaran/{$tx->reference}/bayar", ['total' => 1, 'ends_at' => '2099-01-01']);
        $sub = Subscription::query()->sole();
        $this->assertSame('367000.00', (string) $sub->amount);
        $this->assertTrue($sub->ends_at->lt(now()->addDays(31)));
    }

    public function test_cancelled_transaction_cannot_be_paid_later(): void
    {
        $this->actingAs($this->patient)->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id]);
        $tx = Transaction::query()->sole();
        $this->post("/pasien/pembayaran/{$tx->reference}/batal")->assertRedirect();
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar")->assertSessionHasErrors('payment');
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_only_patients_reach_membership_and_only_admins_the_panel(): void
    {
        $this->get('/pasien/membership')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->doctor()->create())->get('/pasien/membership')->assertForbidden();
        $this->actingAs($this->admin)->post('/pasien/membership/beli', ['membership_plan_id' => $this->monthly->id])->assertForbidden();
        $this->actingAs($this->patient)->get('/admin/membership/subscriptions')->assertForbidden();
        $this->actingAs($this->patient)->get('/admin/finance/transactions')->assertForbidden();
    }

    // ---------------------------------------------------------- entitlements

    public function test_discount_is_premium_only_and_calculated_on_server(): void
    {
        $service = Service::query()->first();
        $benefit = new MembershipBenefit(['name' => 'Diskon 10%', 'benefit_type' => BenefitType::ServiceDiscount, 'discount_type' => 'percentage',
            'benefit_value' => 10, 'max_discount' => 25000, 'min_purchase' => 100000, 'configuration' => ['service_ids' => [$service->id]], 'is_active' => true]);
        $benefit->save();

        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 300000)['discount']);
        $sub = $this->buy($this->patient, $this->monthly)->subscription;
        $this->assertSame(20000.0, $this->service->discountFor($this->patient, $service->id, 200000)['discount']);
        $this->assertSame(25000.0, $this->service->discountFor($this->patient, $service->id, 500000)['discount']);
        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 50000)['discount']);

        $this->travelTo($sub->ends_at->copy()->addMinute());
        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 200000)['discount']);
    }
}
