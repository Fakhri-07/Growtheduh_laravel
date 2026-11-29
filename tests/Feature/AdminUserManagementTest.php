<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_existing_and_new_admin_pages_load(): void
    {
        foreach (['/admin', '/admin/users', '/admin/users/create', '/admin/testimonials', '/admin/articles/create', '/admin/team-members'] as $url) {
            $this->get($url)->assertOk();
        }
        $doctor = User::factory()->doctor()->create();
        $this->get('/admin/users/'.$doctor->id.'/edit')->assertOk();
    }

    public function test_filament_admin_login_still_works_as_fallback(): void
    {
        auth()->logout();
        $admin = User::factory()->admin()->create(['email' => 'fallback@example.com', 'password' => 'Admin123!']);
        User::factory()->patient()->create(['email' => 'pasien-fb@example.com', 'password' => 'Patient123!']);

        $this->get('/admin/login')->assertOk();
        Livewire::test(Login::class)
            ->fillForm(['email' => 'fallback@example.com', 'password' => 'Admin123!'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        // Non-admins are still refused by the panel's own login.
        Livewire::test(Login::class)
            ->fillForm(['email' => 'pasien-fb@example.com', 'password' => 'Patient123!'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_signing_out_of_the_panel_returns_to_unified_login(): void
    {
        $this->post(route('filament.admin.auth.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_can_create_a_doctor_account(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Dr. Rina', 'email' => 'rina@example.com', 'role' => 'doctor', 'is_active' => true,
                'password' => 'Rahasia123',
                'doctorProfile.specialization' => 'Psikologi Klinis',
                'doctorProfile.license_number' => 'SIPP-123',
                'doctor_verification' => 'approved',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $doctor = User::query()->where('email', 'rina@example.com')->sole();
        $this->assertSame(Role::Doctor, $doctor->role);
        $this->assertFalse($doctor->is_admin);
        $this->assertSame('Psikologi Klinis', $doctor->doctorProfile->specialization);
        $this->assertSame('SIPP-123', $doctor->doctorProfile->license_number);
        $this->assertTrue($doctor->isVerifiedDoctor());
        $this->assertNotNull($doctor->doctorProfile->verified_at);
    }

    public function test_admin_can_create_a_patient_with_profile(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Pasien Baru', 'email' => 'pasien@example.com', 'role' => 'patient', 'is_active' => true,
                'password' => 'Rahasia123', 'patientProfile.phone' => '081200001111',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $patient = User::query()->where('email', 'pasien@example.com')->sole();
        $this->assertSame(Role::Patient, $patient->role);
        $this->assertSame('081200001111', $patient->patientProfile->phone);
    }

    public function test_admin_can_approve_reject_and_deactivate_from_the_table(): void
    {
        $doctor = User::factory()->doctor(VerificationStatus::Pending)->create();

        Livewire::test(ListUsers::class)->callAction(TestAction::make('approve')->table($doctor));
        $this->assertTrue($doctor->fresh()->isVerifiedDoctor());

        Livewire::test(ListUsers::class)->callAction(TestAction::make('reject')->table($doctor));
        $this->assertSame(VerificationStatus::Rejected, $doctor->doctorProfile->fresh()->verification_status);

        Livewire::test(ListUsers::class)->callAction(TestAction::make('deactivate')->table($doctor));
        $this->assertFalse($doctor->fresh()->is_active);

        Livewire::test(ListUsers::class)->callAction(TestAction::make('activate')->table($doctor));
        $this->assertTrue($doctor->fresh()->is_active);
    }

    public function test_admin_can_change_a_role_and_is_admin_follows(): void
    {
        $patient = User::factory()->patient()->create();

        Livewire::test(EditUser::class, ['record' => $patient->getRouteKey()])
            ->fillForm(['role' => 'admin'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($patient->fresh()->is_admin);
        $this->assertSame(Role::Admin, $patient->fresh()->role);
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        // The role / status fields are disabled for yourself; forcing values in is ignored server-side.
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->fillForm(['name' => 'Admin Diubah', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $admin = $this->admin->fresh();
        $this->assertSame('Admin Diubah', $admin->name);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->is_active);

        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->fillForm(['role' => 'doctor', 'doctor_verification' => 'approved'])
            ->call('save');
        $this->assertSame(Role::Admin, $this->admin->fresh()->role);
        $this->assertTrue($this->admin->fresh()->is_admin);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('deactivate')->table($this->admin))
            ->assertActionHidden(TestAction::make('delete')->table($this->admin));
    }
}
