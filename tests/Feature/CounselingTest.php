<?php

namespace Tests\Feature;

use App\Enums\Counseling\BookingStatus;
use App\Enums\Membership\BenefitType;
use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Finance\CounselingBookingResource\Pages\ListCounselingBookings;
use App\Filament\Resources\Finance\RevenueSharingRuleResource\Pages\CreateRevenueSharingRule;
use App\Filament\Widgets\FinanceStats;
use App\Models\CounselingBooking;
use App\Models\DoctorEarning;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use App\Models\RevenueSharingRule;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CounselingService;
use App\Services\RevenueShareService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\CounselingSeeder;
use Database\Seeders\MembershipPlanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CounselingTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    private User $doctor;

    private User $admin;

    private Service $service;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed(ContentSeeder::class);
        $this->seed(MembershipPlanSeeder::class);
        $this->seed(CounselingSeeder::class);
        $this->patient = User::factory()->patient()->create();
        $this->doctor = User::factory()->doctor()->create(['name' => 'Dr. Andi Pratama']);
        $this->doctor->doctorProfile->forceFill(['specialization' => 'Clinical Psychology'])->save();
        $this->admin = User::factory()->admin()->create();
        $this->service = Service::query()->bookable()->firstOrFail();
        $this->date = array_key_first(app(CounselingService::class)->availableDates());
    }

    private function book(array $overrides = [], ?User $patient = null): CounselingBooking
    {
        $this->actingAs($patient ?? $this->patient)->post('/pasien/konseling/pesan', array_merge([
            'service_id' => $this->service->id, 'doctor_id' => $this->doctor->id,
            'date' => $this->date, 'time' => '09:00', 'sessions' => 1,
        ], $overrides))->assertRedirect();

        return CounselingBooking::query()->latest('id')->firstOrFail();
    }

    private function pay(CounselingBooking $booking): Transaction
    {
        $tx = $booking->transaction()->firstOrFail();
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar")->assertRedirect();

        return $tx->fresh();
    }

    // ------------------------------------------------------------- booking flow

    public function test_patient_sees_services_and_eligible_doctors_only(): void
    {
        $pending = User::factory()->doctor(VerificationStatus::Pending)->create(['name' => 'Dr. Menunggu']);
        $inactive = User::factory()->doctor()->inactive()->create(['name' => 'Dr. Nonaktif']);

        $this->actingAs($this->patient)->get('/pasien/konseling')->assertOk()->assertSee($this->service->title)->assertSee('Rp225.000');
        $this->get('/pasien/konseling/pesan?layanan='.$this->service->slug)->assertOk()
            ->assertSee('Dr. Andi Pratama')->assertSee('Clinical Psychology')
            ->assertDontSee('Dr. Menunggu')->assertDontSee('Dr. Nonaktif');
        $this->get('/pasien/konseling/pesan?layanan='.$this->service->slug.'&psikolog='.$this->doctor->id.'&tanggal='.$this->date)
            ->assertSee('09:00')->assertSee('Lanjut ke pembayaran');

        foreach ([$pending, $inactive] as $d) {
            $this->post('/pasien/konseling/pesan', ['service_id' => $this->service->id, 'doctor_id' => $d->id, 'date' => $this->date, 'time' => '09:00', 'sessions' => 1])
                ->assertSessionHasErrors('booking');
        }
        $this->assertSame(0, CounselingBooking::query()->count());
    }

    public function test_booking_is_paid_and_confirmed_with_snapshot_and_whatsapp(): void
    {
        SiteSetting::query()->firstOrCreate(['id' => 1])->update(['whatsapp_number' => '0812-3456-7890']);
        $booking = $this->book(['sessions' => 2, 'notes' => 'online']);

        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame($this->patient->id, $booking->user_id);
        $this->assertSame($this->doctor->id, $booking->doctor_id);
        $this->assertSame('225000.00', (string) $booking->unit_price);
        $this->assertSame('450000.00', (string) $booking->total);
        $tx = $booking->transaction;
        $this->assertSame(TransactionType::Counseling, $tx->type);
        $this->assertSame('450000.00', (string) $tx->total);

        // Unpaid: no contact link, and the detail page does not show one.
        $this->assertNull(app(CounselingService::class)->whatsappUrl($booking));
        // (the site-wide "Chat Admin" button is always present; the booking's own contact button is not)
        $this->get("/pasien/konseling/{$booking->reference}")->assertOk()
            ->assertDontSee('Hubungi GROWTHEDUH via WhatsApp')->assertDontSee(rawurlencode('Kode booking saya'), false)->assertSee('Lanjutkan pembayaran');

        $tx = $this->pay($booking);
        $booking->refresh();
        $this->assertSame(TransactionStatus::Paid, $tx->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        $url = app(CounselingService::class)->whatsappUrl($booking);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString(rawurlencode($booking->reference), $url);
        $this->assertStringContainsString(rawurlencode('Dr. Andi Pratama'), $url);
        $this->assertStringNotContainsString(rawurlencode($this->patient->email), $url);
        $this->get("/pasien/pembayaran/{$tx->reference}")->assertSee('Hubungi GROWTHEDUH via WhatsApp')->assertSee('wa.me/6281234567890', false);

        // Price change later does not touch the booking.
        $this->service->update(['price_per_session' => 300000]);
        $this->assertSame('450000.00', (string) $booking->fresh()->total);
    }

    public function test_meeting_link_only_shown_for_paid_bookings(): void
    {
        $unpaid = $this->book();
        $unpaid->forceFill(['meeting_url' => 'https://zoom.us/j/123', 'meeting_platform' => 'zoom'])->save();
        $this->get("/pasien/konseling/{$unpaid->reference}")->assertDontSee('https://zoom.us/j/123');

        $this->pay($unpaid);
        $this->get("/pasien/konseling/{$unpaid->reference}")->assertSee('https://zoom.us/j/123')->assertSee('Gabung konsultasi (Zoom)');

        // The psychologist can set their own booking's link; another psychologist cannot.
        $this->actingAs($this->doctor)->put("/dokter/booking/{$unpaid->reference}/tautan", ['meeting_platform' => 'google_meet', 'meeting_url' => 'https://meet.google.com/abc-defg-hij'])
            ->assertSessionHasNoErrors();
        $this->assertSame('https://meet.google.com/abc-defg-hij', $unpaid->fresh()->meeting_url);
        $other = User::factory()->doctor()->create();
        $this->actingAs($other)->put("/dokter/booking/{$unpaid->reference}/tautan", ['meeting_url' => 'https://evil.example'])->assertNotFound();
    }

    public function test_patients_cannot_see_or_pay_others_bookings_or_change_prices(): void
    {
        $booking = $this->book(['unit_price' => 1, 'total' => 1, 'status' => 'confirmed', 'user_id' => $this->admin->id]);
        $this->assertSame('225000.00', (string) $booking->total);
        $this->assertSame($this->patient->id, $booking->user_id);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);

        $other = User::factory()->patient()->create();
        $this->actingAs($other)->get("/pasien/konseling/{$booking->reference}")->assertNotFound();
        $this->post("/pasien/pembayaran/{$booking->transaction->reference}/bayar")->assertNotFound();
        $this->get('/pasien/konseling')->assertDontSee($booking->reference);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
    }

    public function test_slot_cannot_be_double_booked_and_frees_after_expiry(): void
    {
        $first = $this->book();
        $other = User::factory()->patient()->create();
        $this->actingAs($other)->post('/pasien/konseling/pesan', ['service_id' => $this->service->id, 'doctor_id' => $this->doctor->id, 'date' => $this->date, 'time' => '09:00', 'sessions' => 1])
            ->assertSessionHasErrors('booking');

        $this->travel(31)->minutes(); // payment window (30 min) passed
        $this->actingAs($this->patient)->post("/pasien/pembayaran/{$first->transaction->reference}/bayar")->assertSessionHasErrors('payment');
        $this->artisan('counseling:expire-unpaid')->assertSuccessful();
        $this->assertSame(BookingStatus::Expired, $first->fresh()->status);
        $this->assertSame(TransactionStatus::Cancelled, $first->transaction->fresh()->status);

        $this->book([], $other); // slot is free again
        $this->assertSame(2, CounselingBooking::query()->count());
    }

    public function test_double_pay_creates_one_confirmation_and_one_earning(): void
    {
        $booking = $this->book();
        $tx = $this->pay($booking);
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar");
        $this->post("/pasien/pembayaran/{$tx->reference}/bayar");
        $this->assertSame(1, DoctorEarning::query()->count());
        $this->assertSame(1, Transaction::query()->count());
    }

    public function test_premium_discount_applies_to_booking_and_is_snapshotted(): void
    {
        $benefit = new MembershipBenefit(['name' => 'Diskon konseling 10%', 'benefit_type' => BenefitType::ServiceDiscount,
            'discount_type' => 'percentage', 'benefit_value' => 10, 'is_active' => true]);
        $benefit->save();

        $free = $this->book();
        $this->assertSame('0.00', (string) $free->discount_amount);

        $this->post('/pasien/membership/beli', ['membership_plan_id' => MembershipPlan::query()->where('slug', 'premium-bulanan')->value('id')]);
        $this->post('/pasien/pembayaran/'.Transaction::query()->where('type', 'membership')->value('reference').'/bayar');

        $premium = $this->book(['time' => '10:30']);
        $this->assertSame('22500.00', (string) $premium->discount_amount);
        $this->assertSame('202500.00', (string) $premium->total);
        $this->assertSame('Diskon konseling 10%', $premium->pricing_snapshot['discount']['name']);
    }

    // ------------------------------------------------------------ revenue share

    public function test_revenue_split_uses_precedence_and_snapshots(): void
    {
        RevenueSharingRule::create(['name' => 'Global', 'doctor_percentage' => 60, 'platform_percentage' => 40, 'is_active' => true]);
        RevenueSharingRule::create(['name' => 'Layanan', 'service_id' => $this->service->id, 'doctor_percentage' => 65, 'platform_percentage' => 35, 'is_active' => true]);
        RevenueSharingRule::create(['name' => 'Psikolog', 'doctor_id' => $this->doctor->id, 'doctor_percentage' => 70, 'platform_percentage' => 30, 'is_active' => true]);
        $exact = RevenueSharingRule::create(['name' => 'Psikolog+layanan', 'doctor_id' => $this->doctor->id, 'service_id' => $this->service->id,
            'doctor_percentage' => 75, 'platform_percentage' => 25, 'is_active' => true]);

        $svc = app(RevenueShareService::class);
        $this->assertSame('Psikolog+layanan', $svc->ruleFor($this->doctor->id, $this->service->id)->name);
        $this->assertSame('Psikolog', $svc->ruleFor($this->doctor->id, 999)->name);
        $this->assertSame('Layanan', $svc->ruleFor(999, $this->service->id)->name);
        $this->assertSame('Global', $svc->ruleFor(999, 998)->name);

        $tx = $this->pay($this->book());
        $earning = DoctorEarning::query()->sole();
        $this->assertSame($tx->id, $earning->transaction_id);
        $this->assertSame('225000.00', (string) $earning->gross_amount);
        $this->assertSame('168750.00', (string) $earning->doctor_share);   // 75%
        $this->assertSame('56250.00', (string) $earning->platform_share);  // 25%
        $this->assertSame($exact->id, $earning->revenue_sharing_rule_id);
        $this->assertTrue($earning->is_simulated);

        $exact->update(['doctor_percentage' => 50, 'platform_percentage' => 50]);
        $this->assertSame('168750.00', (string) $earning->fresh()->doctor_share); // history unchanged
    }

    public function test_invalid_percentages_are_rejected(): void
    {
        try {
            RevenueSharingRule::create(['name' => 'Salah', 'doctor_percentage' => 70, 'platform_percentage' => 40]);
            $this->fail('Rule over 100% must be rejected.');
        } catch (\InvalidArgumentException) {
        }

        $this->actingAs($this->admin);
        Livewire::test(CreateRevenueSharingRule::class)
            ->fillForm(['name' => 'Kurang', 'doctor_percentage' => 50, 'platform_percentage' => 40, 'is_active' => true])
            ->call('create')->assertHasFormErrors(['platform_percentage']);
        $this->assertSame(0, RevenueSharingRule::query()->count());
    }

    public function test_membership_revenue_is_never_counseling_revenue(): void
    {
        RevenueSharingRule::create(['name' => 'Global', 'doctor_percentage' => 60, 'platform_percentage' => 40, 'is_active' => true]);
        $this->actingAs($this->patient)->post('/pasien/membership/beli', ['membership_plan_id' => MembershipPlan::query()->where('slug', 'premium-bulanan')->value('id')]);
        $this->post('/pasien/pembayaran/'.Transaction::query()->value('reference').'/bayar');

        $this->assertSame(0, DoctorEarning::query()->count());
        $this->assertSame(TransactionType::Membership, Transaction::query()->sole()->type);
    }

    public function test_without_any_rule_everything_is_recorded_for_platform(): void
    {
        $this->pay($this->book());
        $earning = DoctorEarning::query()->sole();
        $this->assertSame('0.00', (string) $earning->doctor_share);
        $this->assertSame('225000.00', (string) $earning->platform_share);
        $this->assertNull($earning->revenue_sharing_rule_id);
    }

    // ------------------------------------------------------------------- admin

    public function test_admin_manages_bookings_and_finance_pages(): void
    {
        RevenueSharingRule::create(['name' => 'Global', 'doctor_percentage' => 60, 'platform_percentage' => 40, 'is_active' => true]);
        $booking = $this->book();
        $tx = $this->pay($booking);

        $this->actingAs($this->admin);
        foreach (['/admin/finance/counseling-bookings', '/admin/finance/transactions', '/admin/finance/revenue-sharing-rules',
            '/admin/finance/revenue-sharing-rules/create', '/admin/finance/doctor-earnings', '/admin/finance/financial-activity-logs',
            '/admin/services/'.$this->service->slug.'/edit', '/admin/site-settings/'.SiteSetting::current()->id.'/edit', '/admin'] as $url) {
            $this->get($url)->assertOk();
        }
        // Dashboard widgets load lazily; render the revenue widget directly.
        Livewire::test(FinanceStats::class)->assertSee('SIMULASI')->assertSee('Rp225.000');

        Livewire::test(ListCounselingBookings::class)->callAction(TestAction::make('meeting')->table($booking),
            data: ['meeting_platform' => 'zoom', 'meeting_url' => 'https://zoom.us/j/999', 'meeting_instructions' => 'Masuk 5 menit lebih awal']);
        $this->assertSame('https://zoom.us/j/999', $booking->fresh()->meeting_url);

        Livewire::test(ListCounselingBookings::class)->callAction(TestAction::make('cancel')->table($booking), data: ['reason' => 'Psikolog berhalangan']);
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(TransactionStatus::Refunded, $tx->fresh()->status);
        $this->assertSame('reversed', DoctorEarning::query()->sole()->status);
        $this->assertDatabaseHas('financial_activity_logs', ['action' => 'booking_cancelled', 'admin_id' => $this->admin->id]);
    }

    public function test_non_admins_cannot_open_finance_admin(): void
    {
        foreach ([$this->patient, $this->doctor] as $user) {
            $this->actingAs($user)->get('/admin/finance/transactions')->assertForbidden();
            $this->actingAs($user)->get('/admin/finance/revenue-sharing-rules')->assertForbidden();
        }
        $this->actingAs($this->doctor)->get('/pasien/konseling')->assertForbidden();
    }
}
