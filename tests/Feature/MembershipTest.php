<?php

namespace Tests\Feature;

use App\Enums\Membership\ActivationType;
use App\Enums\Membership\BenefitType;
use App\Enums\Membership\MembershipLevel;
use App\Enums\Membership\RequestStatus;
use App\Enums\Membership\SubscriptionStatus;
use App\Filament\Resources\Membership\MembershipPlanResource\Pages\CreateMembershipPlan;
use App\Filament\Resources\Membership\MembershipPlanResource\Pages\EditMembershipPlan;
use App\Filament\Resources\Membership\MembershipRequestResource\Pages\ListMembershipRequests;
use App\Filament\Resources\Membership\SubscriptionResource\Pages\ListSubscriptions;
use App\Models\Article;
use App\Models\MembershipActivityLog;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use App\Models\MembershipRequest;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\MembershipNotification;
use App\Services\MembershipException;
use App\Services\MembershipService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MembershipPlanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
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

    private function requestPlan(User $patient, MembershipPlan $plan): TestResponse
    {
        return $this->actingAs($patient)->post('/pasien/membership/pengajuan', ['membership_plan_id' => $plan->id]);
    }

    // ------------------------------------------------------------ registration

    public function test_new_and_existing_patients_are_free_without_any_record(): void
    {
        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@example.com', 'phone' => '081234567890',
            'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'terms' => '1',
            'membership_level' => 'premium', 'membership' => 'premium', 'subscription' => '1']);
        $new = User::query()->where('email', 'baru@example.com')->sole();

        $this->assertSame(MembershipLevel::Free, $this->service->level($new));
        $this->assertSame(MembershipLevel::Free, $this->service->level($this->patient));
        $this->assertSame(0, Subscription::query()->count()); // Free needs no row → no duplicates possible
        $this->get('/pasien/membership')->assertOk()->assertSee('Free Member');
    }

    // ------------------------------------------------------------------- plans

    public function test_admin_can_create_and_edit_plans(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(CreateMembershipPlan::class)
            ->fillForm(['name' => 'Premium Triwulan', 'slug' => 'premium-triwulan', 'price' => 120000, 'duration_days' => 90, 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $plan = MembershipPlan::query()->where('slug', 'premium-triwulan')->sole();
        $this->assertSame(90, $plan->duration_days);
        $this->assertSame('120000.00', (string) $plan->price);

        Livewire::test(EditMembershipPlan::class, ['record' => $plan->getRouteKey()])
            ->fillForm(['price' => 150000, 'duration_days' => 91])->call('save')->assertHasNoFormErrors();
        $this->assertSame(91, $plan->fresh()->duration_days);
        $this->assertSame('150000.00', (string) $plan->fresh()->price);

        foreach (['/admin/membership/membership-plans', '/admin/membership/membership-benefits', '/admin/membership/membership-benefits/create',
            '/admin/membership/membership-requests', '/admin/membership/subscriptions', '/admin/membership/membership-activity-logs', '/admin'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_inactive_plans_cannot_be_requested_or_listed(): void
    {
        $this->monthly->update(['is_active' => false]);
        $this->actingAs($this->patient)->get('/pasien/membership')->assertDontSee('Ajukan Premium Bulanan');
        $this->requestPlan($this->patient, $this->monthly)->assertSessionHasErrors('membership_plan_id');
        $this->requestPlan($this->patient, new MembershipPlan(['id' => 99999]))->assertSessionHasErrors('membership_plan_id');
        $this->assertSame(0, MembershipRequest::query()->count());
    }

    public function test_subscription_keeps_plan_snapshot_after_plan_changes(): void
    {
        $this->monthly->update(['price' => 50000]);
        $sub = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Uji');
        $this->monthly->update(['name' => 'Nama Baru', 'price' => 99000, 'duration_days' => 10]);

        $sub->refresh();
        $this->assertSame('Premium Bulanan', $sub->planName());
        $this->assertSame('50000.00', (string) $sub->amount);
        $this->assertSame(30, $sub->plan_snapshot['duration_days']);
        $this->assertEqualsWithDelta(30, $sub->starts_at->diffInDays($sub->ends_at), 0.01);
    }

    // ---------------------------------------------------------------- requests

    public function test_patient_views_plans_and_submits_request_without_activation(): void
    {
        $this->actingAs($this->patient)->get('/pasien/membership')->assertOk()
            ->assertSee('Premium Bulanan')->assertSee('Premium Tahunan')->assertSee('Hubungi admin')
            ->assertDontSee('pembayaran berhasil', false);

        $this->requestPlan($this->patient, $this->monthly)->assertRedirect()->assertSessionHas('status');
        $request = MembershipRequest::query()->sole();
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame($this->patient->id, $request->user_id);
        $this->assertFalse($this->service->isPremium($this->patient)); // not activated by clicking
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'request_submitted');

        $this->get('/pasien/membership')->assertSee('Menunggu tinjauan');
    }

    public function test_duplicate_pending_requests_are_blocked_but_allowed_after_cancel(): void
    {
        $this->requestPlan($this->patient, $this->monthly);
        $this->requestPlan($this->patient, $this->monthly)->assertSessionHasErrors('membership_plan_id');
        $this->assertSame(1, MembershipRequest::query()->count());

        $first = MembershipRequest::query()->sole();
        $this->post("/pasien/membership/pengajuan/{$first->id}/batal")->assertRedirect();
        $this->assertSame(RequestStatus::Cancelled, $first->fresh()->status);
        $this->requestPlan($this->patient, $this->monthly)->assertSessionHasNoErrors();
        $this->assertSame(2, MembershipRequest::query()->count());
    }

    public function test_patients_only_see_and_cancel_their_own_requests(): void
    {
        $other = User::factory()->patient()->create();
        $this->requestPlan($other, $this->yearly);
        $othersRequest = MembershipRequest::query()->sole();

        $this->actingAs($this->patient)->get('/pasien/membership')->assertSee('Belum ada pengajuan');
        $this->post("/pasien/membership/pengajuan/{$othersRequest->id}/batal")->assertNotFound();
        $this->assertSame(RequestStatus::Pending, $othersRequest->fresh()->status);
    }

    public function test_patient_cannot_approve_or_change_membership(): void
    {
        $this->requestPlan($this->patient, $this->monthly);
        $request = MembershipRequest::query()->sole();

        $this->expectException(MembershipException::class);
        try {
            $this->service->approve($request, $this->patient);
        } finally {
            $this->assertSame(RequestStatus::Pending, $request->fresh()->status);
            $this->assertSame(0, Subscription::query()->count());
            // No patient route can change status/level, and /admin is forbidden.
            $this->actingAs($this->patient)->get('/admin/membership/membership-requests')->assertForbidden();
            $this->put('/pasien/profil', ['name' => 'X', 'email' => $this->patient->email, 'phone' => '081234567890', 'membership_level' => 'premium']);
            $this->assertFalse($this->service->isPremium($this->patient->fresh()));
        }
    }

    // ----------------------------------------------------------- admin approval

    public function test_admin_approves_request_creating_one_subscription_and_log(): void
    {
        $this->requestPlan($this->patient, $this->monthly);
        $request = MembershipRequest::query()->sole();

        $this->actingAs($this->admin);
        Livewire::test(ListMembershipRequests::class)->callAction(TestAction::make('approve')->table($request));

        $request->refresh();
        $this->assertSame(RequestStatus::Approved, $request->status);
        $this->assertSame($this->admin->id, $request->reviewed_by);
        $sub = Subscription::query()->sole();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertSame(ActivationType::AdminGrant, $sub->activation_type);
        $this->assertSame($this->admin->id, $sub->activated_by);
        $this->assertSame($request->id, $sub->membership_request_id);
        $this->assertTrue($this->service->isPremium($this->patient));
        $this->assertTrue(MembershipActivityLog::query()->where('action', 'request_approved')->where('admin_id', $this->admin->id)->exists());
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'request_approved');

        // Approving again (double click / second admin) creates nothing new.
        try {
            $this->service->approve($request, $this->admin);
            $this->fail('Second approval should be refused.');
        } catch (MembershipException) {
        }
        $this->assertSame(1, Subscription::query()->count());

        $this->actingAs($this->patient)->get('/pasien/dashboard')->assertSee('Premium Member')->assertSee('Kelola membership');
    }

    public function test_admin_rejects_with_reason_and_premium_is_not_granted(): void
    {
        $this->requestPlan($this->patient, $this->yearly);
        $request = MembershipRequest::query()->sole();

        $this->actingAs($this->admin);
        Livewire::test(ListMembershipRequests::class)
            ->callAction(TestAction::make('reject')->table($request), data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);
        Livewire::test(ListMembershipRequests::class)
            ->callAction(TestAction::make('reject')->table($request), data: ['reason' => 'Data belum lengkap']);

        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
        $this->assertSame('Data belum lengkap', $request->fresh()->rejection_reason);
        $this->assertFalse($this->service->isPremium($this->patient));
        $this->assertTrue(MembershipActivityLog::query()->where('action', 'request_rejected')->exists());
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'request_rejected');

        $this->actingAs($this->patient)->get('/pasien/membership')->assertSee('Ditolak')->assertSee('Data belum lengkap');
    }

    // ------------------------------------------------------------- manual grant

    public function test_admin_grants_premium_directly_with_audit(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListSubscriptions::class)
            ->callAction('grant', data: [
                'user_id' => $this->patient->id, 'membership_plan_id' => $this->monthly->id,
                'activation_type' => ActivationType::PromotionalGrant->value,
                'starts_at' => now()->toDateTimeString(), 'duration_days' => 14, 'reason' => 'Promo peluncuran',
            ])->assertHasNoFormErrors();

        $sub = Subscription::query()->sole();
        $this->assertSame(ActivationType::PromotionalGrant, $sub->activation_type);
        $this->assertSame($this->admin->id, $sub->activated_by);
        $this->assertSame('Promo peluncuran', $sub->activation_reason);
        $this->assertEqualsWithDelta(14, $sub->starts_at->diffInDays($sub->ends_at), 0.01);
        $this->assertTrue(MembershipActivityLog::query()->where('action', 'subscription_activated')->where('admin_id', $this->admin->id)->exists());
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'activated');
    }

    public function test_manual_grant_requires_reason_and_valid_dates(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListSubscriptions::class)
            ->callAction('grant', data: ['user_id' => $this->patient->id, 'membership_plan_id' => $this->monthly->id,
                'activation_type' => 'admin_grant', 'starts_at' => now()->toDateTimeString(), 'reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        foreach ([fn () => $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, '  '),
            fn () => $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'x', now(), now()->subDay()),
            fn () => $this->service->grant($this->admin, $this->monthly, $this->admin, ActivationType::AdminGrant, 'bukan pasien'),
            fn () => $this->service->grant($this->patient, $this->monthly, $this->patient, ActivationType::AdminGrant, 'bukan admin')] as $call) {
            try {
                $call();
                $this->fail('Grant should be refused.');
            } catch (MembershipException) {
            }
        }
        $this->assertSame(0, Subscription::query()->count());
    }

    // -------------------------------------------------------------- lifecycle

    public function test_expiry_removes_premium_immediately_and_preserves_history(): void
    {
        $sub = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Uji');
        $this->assertTrue($this->service->isPremium($this->patient));

        $this->travelTo($sub->ends_at->copy()->addMinute());
        // Job has NOT run yet, but the patient is already Free.
        $this->assertFalse($this->service->isPremium($this->patient));
        $this->assertSame(MembershipLevel::Free, $this->service->level($this->patient));

        $this->artisan('membership:process')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $sub->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        Notification::assertSentToTimes($this->patient, MembershipNotification::class, 2); // activated + expired
        $this->artisan('membership:process'); // no duplicate expiry notice
        Notification::assertSentToTimes($this->patient, MembershipNotification::class, 2);

        // Can request again, and sees the history.
        $this->requestPlan($this->patient, $this->monthly)->assertSessionHasNoErrors();
        $this->get('/pasien/membership')->assertSee('Berakhir')->assertSee('Free Member');
    }

    public function test_renewal_before_expiry_keeps_remaining_time(): void
    {
        $first = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Awal');
        $this->travel(10)->days();

        $this->requestPlan($this->patient, $this->monthly);
        $renewal = $this->service->approve(MembershipRequest::query()->sole(), $this->admin);

        $this->assertEquals($first->ends_at->toDateTimeString(), $renewal->starts_at->toDateTimeString());
        $this->assertEqualsWithDelta(30, $renewal->starts_at->diffInDays($renewal->ends_at), 0.01);
        $this->assertSame(2, Subscription::query()->count());
        $this->assertTrue(MembershipActivityLog::query()->where('action', 'subscription_renewed')->exists());
        Notification::assertSentTo($this->patient, MembershipNotification::class, fn ($n) => $n->event === 'renewed');

        // Still Premium across the boundary into the renewed period.
        $this->travelTo($first->ends_at->copy()->addHour());
        $this->assertSame($renewal->id, $this->service->currentSubscription($this->patient)->id);
    }

    public function test_renewal_after_expiry_starts_on_approval(): void
    {
        $first = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Awal');
        $this->travelTo($first->ends_at->copy()->addDays(5));
        $this->requestPlan($this->patient, $this->monthly);
        $renewal = $this->service->approve(MembershipRequest::query()->sole(), $this->admin);

        $this->assertTrue($renewal->starts_at->isSameMinute(now()));
        $this->assertTrue($this->service->isPremium($this->patient));
    }

    public function test_expiry_reminders_are_sent_once_per_mark(): void
    {
        $sub = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Uji');
        $this->travelTo($sub->ends_at->copy()->subDays(6));
        $this->assertSame(1, $this->service->sendExpiryReminders([7, 3]));
        $this->assertSame(0, $this->service->sendExpiryReminders([7, 3]));
        $this->travelTo($sub->ends_at->copy()->subDays(2));
        $this->assertSame(1, $this->service->sendExpiryReminders([7, 3]));
        $this->assertSame(0, $this->service->sendExpiryReminders([7, 3]));
    }

    // --------------------------------------------------- entitlements & benefits

    public function test_premium_articles_are_enforced_on_the_server(): void
    {
        $article = Article::query()->create(['slug' => 'eksklusif', 'title' => 'Materi Eksklusif', 'excerpt' => 'Ringkasan terbuka.',
            'content' => 'ISI RAHASIA PREMIUM', 'status' => 'published', 'published_at' => now()->subHour()]);
        $article->forceFill(['is_premium' => true])->save();

        $this->get('/artikel/eksklusif')->assertOk()->assertSee('Ringkasan terbuka.')->assertDontSee('ISI RAHASIA PREMIUM');
        $this->actingAs($this->patient)->get('/artikel/eksklusif')->assertDontSee('ISI RAHASIA PREMIUM')->assertSee('Lihat membership Premium');

        $sub = $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Uji');
        $this->get('/artikel/eksklusif')->assertSee('ISI RAHASIA PREMIUM');

        $this->travelTo($sub->ends_at->copy()->addMinute());
        $this->get('/artikel/eksklusif')->assertDontSee('ISI RAHASIA PREMIUM');
    }

    public function test_discount_is_calculated_on_the_server_for_premium_only(): void
    {
        $service = Service::query()->first();
        $other = Service::query()->whereKeyNot($service->id)->first();
        $benefit = new MembershipBenefit(['name' => 'Diskon 10%', 'benefit_type' => BenefitType::ServiceDiscount, 'discount_type' => 'percentage',
            'benefit_value' => 10, 'max_discount' => 25000, 'min_purchase' => 100000, 'configuration' => ['service_ids' => [$service->id]], 'is_active' => true]);
        $benefit->save();

        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 300000)['discount']); // Free

        $this->service->grant($this->patient, $this->monthly, $this->admin, ActivationType::AdminGrant, 'Uji');
        $this->assertSame(20000.0, $this->service->discountFor($this->patient, $service->id, 200000)['discount']);
        $this->assertSame(25000.0, $this->service->discountFor($this->patient, $service->id, 500000)['discount']); // capped
        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 50000)['discount']);      // below minimum
        $this->assertSame(0.0, $this->service->discountFor($this->patient, $other->id, 200000)['discount']);       // other service

        $benefit->forceFill(['ends_at' => now()->subMinute()])->save();
        $this->assertSame(0.0, $this->service->discountFor($this->patient, $service->id, 200000)['discount']);    // benefit window over
    }

    // ------------------------------------------------------------- security

    public function test_only_patients_reach_membership_pages_and_only_admins_the_panel(): void
    {
        $this->get('/pasien/membership')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->doctor()->create())->get('/pasien/membership')->assertForbidden();
        $this->actingAs($this->admin)->get('/pasien/membership')->assertForbidden();
        $this->actingAs($this->patient)->get('/admin/membership/subscriptions')->assertForbidden();
        $this->actingAs($this->patient)->get('/admin/membership/membership-plans')->assertForbidden();
    }

    public function test_patient_never_sees_another_patients_subscription(): void
    {
        $other = User::factory()->patient()->create();
        $this->service->grant($other, $this->yearly, $this->admin, ActivationType::ComplimentaryGrant, 'Komplimen');

        $this->assertFalse($this->service->isPremium($this->patient));
        $this->actingAs($this->patient)->get('/pasien/membership')
            ->assertSee('Belum ada riwayat Premium')->assertDontSee('Komplimen');
    }

    public function test_doctor_and_admin_never_count_as_premium(): void
    {
        $doctor = User::factory()->doctor()->create();
        $this->assertFalse($this->service->isPremium($doctor));
        $this->assertFalse($this->service->isPremium($this->admin));
        $this->assertFalse($this->service->isPremium(null));
    }
}
