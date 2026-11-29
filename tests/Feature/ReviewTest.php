<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->patient = User::factory()->patient()->create(['name' => 'Budi Santoso', 'password' => 'Patient123!']);
        $this->doctor = User::factory()->doctor()->create(['name' => 'Dr. Andi Pratama']);
        $this->doctor->doctorProfile->forceFill(['specialization' => 'Clinical Psychology'])->save();
    }

    private function review(array $overrides = []): array
    {
        return array_merge([
            'doctor_id' => $this->doctor->id,
            'display_name' => 'Ibu R.',
            'rating' => 5,
            'content' => 'Sangat membantu dan hangat.',
            'consent' => '1',
        ], $overrides);
    }

    public function test_patient_sees_form_with_only_eligible_doctors(): void
    {
        $pending = User::factory()->doctor(VerificationStatus::Pending)->create(['name' => 'Dr. Menunggu']);
        $rejected = User::factory()->doctor(VerificationStatus::Rejected)->create(['name' => 'Dr. Ditolak']);
        $inactive = User::factory()->doctor()->inactive()->create(['name' => 'Dr. Nonaktif']);

        $this->actingAs($this->patient)->get('/pasien/ulasan')->assertOk()
            ->assertSee('Dr. Andi Pratama — Clinical Psychology')
            ->assertSee('value="'.$this->doctor->id.'"', false)
            ->assertDontSee('Dr. Menunggu')->assertDontSee('Dr. Ditolak')->assertDontSee('Dr. Nonaktif')
            ->assertSee('Belum ada ulasan'); // empty history state

        $eligible = User::query()->reviewableDoctors()->pluck('id')->all();
        $this->assertSame([$this->doctor->id], $eligible);
        $this->assertNotContains($pending->id, $eligible);
        $this->assertNotContains($rejected->id, $eligible);
        $this->assertNotContains($inactive->id, $eligible);
    }

    public function test_patient_submits_review_and_it_appears_in_history(): void
    {
        $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review())
            ->assertRedirect(route('patient.reviews.index').'#riwayat-ulasan')
            ->assertSessionHas('status');

        $review = Testimonial::query()->sole();
        $this->assertSame($this->patient->id, $review->user_id);
        $this->assertSame($this->doctor->id, $review->doctor_id);
        $this->assertSame('pending', $review->status);
        $this->assertFalse($review->is_verified);

        $this->get('/pasien/ulasan')->assertOk()
            ->assertSee('Sangat membantu dan hangat.')
            ->assertSee('Dr. Andi Pratama')
            ->assertSee('Menunggu tinjauan');
        // Refresh: still there.
        $this->get('/pasien/ulasan')->assertSee('Sangat membantu dan hangat.');
        // Dashboard summary shows it too.
        $this->get('/pasien/dashboard')->assertSee('1 ulasan')->assertSee('Sangat membantu dan hangat.');
    }

    public function test_history_survives_logout_and_login(): void
    {
        $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review());
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => $this->patient->email, 'password' => 'Patient123!'])->assertRedirect(route('patient.dashboard'));
        $this->get('/pasien/ulasan')->assertOk()->assertSee('Sangat membantu dan hangat.');
    }

    public function test_patients_only_see_their_own_history(): void
    {
        $other = User::factory()->patient()->create();
        $this->actingAs($other)->post('/pasien/ulasan', $this->review(['content' => 'Ulasan milik pasien lain.']));

        $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review(['content' => 'Ulasan milik Budi sendiri.']));
        $this->get('/pasien/ulasan')->assertSee('Ulasan milik Budi sendiri.')->assertDontSee('Ulasan milik pasien lain.');
        $this->actingAs($other)->get('/pasien/ulasan')->assertSee('Ulasan milik pasien lain.')->assertDontSee('Ulasan milik Budi sendiri.');
    }

    public function test_author_and_status_cannot_be_forged(): void
    {
        $other = User::factory()->patient()->create();

        $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review([
            'user_id' => $other->id, 'status' => 'approved', 'is_verified' => '1', 'approved_at' => now()->toDateTimeString(),
        ]));

        $review = Testimonial::query()->sole();
        $this->assertSame($this->patient->id, $review->user_id);
        $this->assertSame('pending', $review->status);
        $this->assertFalse($review->is_verified);
        $this->assertNull($review->approved_at);
    }

    public function test_invalid_or_ineligible_doctors_are_rejected(): void
    {
        $pending = User::factory()->doctor(VerificationStatus::Pending)->create();
        $inactive = User::factory()->doctor()->inactive()->create();
        $otherPatient = User::factory()->patient()->create();
        $admin = User::factory()->admin()->create();
        $this->withoutMiddleware(ThrottleRequests::class); // 7 attempts > the 5-per-10-min limit

        foreach ([999999, 'abc', $pending->id, $inactive->id, $otherPatient->id, $admin->id, null] as $id) {
            $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review(['doctor_id' => $id]))
                ->assertSessionHasErrors('doctor_id');
        }
        $this->assertSame(0, Testimonial::query()->count());
    }

    public function test_review_requires_consent_and_valid_rating(): void
    {
        $this->actingAs($this->patient);
        $this->post('/pasien/ulasan', $this->review(['consent' => null]))->assertSessionHasErrors('consent');
        $this->post('/pasien/ulasan', $this->review(['rating' => 9]))->assertSessionHasErrors('rating');
        $this->post('/pasien/ulasan', $this->review(['content' => 'pendek']))->assertSessionHasErrors('content');
        $this->assertSame(0, Testimonial::query()->count());
    }

    public function test_double_submit_creates_one_review_and_honeypot_creates_none(): void
    {
        $this->actingAs($this->patient);
        $this->post('/pasien/ulasan', $this->review());
        $this->post('/pasien/ulasan', $this->review())->assertSessionHas('status');
        $this->assertSame(1, Testimonial::query()->count());

        $this->post('/pasien/ulasan', $this->review(['content' => 'Isi berbeda dari bot.', 'website' => 'http://spam']));
        $this->assertSame(1, Testimonial::query()->count());
    }

    public function test_only_patients_can_write_or_view_reviews(): void
    {
        $this->get('/pasien/ulasan')->assertRedirect(route('login'));
        $this->post('/pasien/ulasan', $this->review())->assertRedirect(route('login'));

        $this->actingAs($this->doctor)->get('/pasien/ulasan')->assertForbidden();
        $this->actingAs($this->doctor)->post('/pasien/ulasan', $this->review())->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post('/pasien/ulasan', $this->review())->assertForbidden();
        $this->assertSame(0, Testimonial::query()->count());

        // The old anonymous endpoint is gone.
        auth()->logout();
        $this->post('/ulasan', $this->review())->assertStatus(405);
    }

    public function test_public_pages_show_only_approved_reviews_and_doctor_profile_only_its_own(): void
    {
        $member = TeamMember::query()->where('slug', 'tri-wisda')->sole();
        $this->doctor->doctorProfile->forceFill(['team_member_id' => $member->id])->save();
        $otherDoctor = User::factory()->doctor()->create(['name' => 'Dr. Lain']);

        $this->actingAs($this->patient);
        $this->post('/pasien/ulasan', $this->review(['content' => 'Disetujui untuk Andi.']));
        $this->post('/pasien/ulasan', $this->review(['content' => 'Masih menunggu untuk Andi.']));
        $this->post('/pasien/ulasan', $this->review(['doctor_id' => $otherDoctor->id, 'content' => 'Disetujui untuk dokter lain.']));
        Testimonial::query()->whereIn('content', ['Disetujui untuk Andi.', 'Disetujui untuk dokter lain.'])->update(['status' => 'approved']);

        $this->get('/ulasan')->assertSee('Disetujui untuk Andi.')->assertSee('Ulasan untuk Dr. Andi Pratama')
            ->assertDontSee('Masih menunggu untuk Andi.');
        $this->get('/')->assertSee('Disetujui untuk Andi.')->assertDontSee('Masih menunggu untuk Andi.');
        $this->get('/tim/tri-wisda')->assertSee('Disetujui untuk Andi.')
            ->assertDontSee('Masih menunggu untuk Andi.')->assertDontSee('Disetujui untuk dokter lain.');

        // The patient still sees all three, with their status.
        $this->get('/pasien/ulasan')->assertSee('Masih menunggu untuk Andi.')->assertSee('Dipublikasikan');
    }

    public function test_public_review_section_adapts_to_visitor(): void
    {
        $this->get('/ulasan')->assertSee('Masuk untuk menulis ulasan')->assertSee(route('login'), false);
        $this->actingAs($this->patient)->get('/ulasan')->assertSee(route('patient.reviews.index'), false);
        $this->actingAs($this->doctor)->get('/ulasan')->assertSee('Hanya akun pasien yang dapat menulis ulasan');
    }

    public function test_history_is_paginated_newest_first(): void
    {
        $this->actingAs($this->patient);
        foreach (range(1, 7) as $i) {
            $r = new Testimonial;
            $r->forceFill(['user_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'display_name' => 'Budi',
                'rating' => 4, 'content' => "Ulasan nomor {$i} untuk uji.", 'status' => 'pending',
                'created_at' => now()->subMinutes(10 - $i)])->save();
        }

        $this->get('/pasien/ulasan')->assertSeeInOrder(['Ulasan nomor 7 untuk uji.', 'Ulasan nomor 3 untuk uji.'])
            ->assertDontSee('Ulasan nomor 2 untuk uji.');
        $this->get('/pasien/ulasan?halaman=2')->assertSee('Ulasan nomor 2 untuk uji.')->assertSee('Ulasan nomor 1 untuk uji.');
    }

    public function test_existing_moderation_still_works_and_shows_doctor(): void
    {
        $this->actingAs($this->patient)->post('/pasien/ulasan', $this->review());
        $review = Testimonial::query()->sole();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/testimonials')->assertOk()->assertSee('Dr. Andi Pratama')->assertSee('Budi Santoso');
        $this->get('/admin/testimonials/'.$review->id.'/edit')->assertOk();

        Livewire::test(ListTestimonials::class)->callAction(TestAction::make('approve')->table($review));
        $this->assertSame('approved', $review->fresh()->status);
        $this->assertNotNull($review->fresh()->approved_at);
        $this->assertSame($this->doctor->id, $review->fresh()->doctor_id);

        Livewire::test(ListTestimonials::class)->filterTable('status', 'approved')
            ->callAction(TestAction::make('reject')->table($review));
        $this->assertSame('rejected', $review->fresh()->status);
    }
}
