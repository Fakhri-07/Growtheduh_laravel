<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DummyUserSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '0812-3456-7890',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ], $overrides);
    }

    // ------------------------------------------------------------ pages & navbar

    public function test_auth_pages_load_and_navbar_shows_guest_links(): void
    {
        foreach (['/login', '/register', '/lupa-kata-sandi', '/reset-kata-sandi/abc?email=a@b.c'] as $url) {
            $this->get($url)->assertOk();
        }
        // One form, no role picker; the old psychologist login now points to it.
        $this->get('/login')->assertDontSee('name="role"', false)->assertSee('Selamat Datang Kembali!');
        $this->get('/dokter/login')->assertRedirect('/login')->assertStatus(301);
        $this->get('/')->assertSee(route('login'), false)->assertSee(route('register'), false);
    }

    public function test_navbar_shows_name_dashboard_and_logout_when_signed_in(): void
    {
        $patient = User::factory()->patient()->create(['name' => 'Budi Uji']);
        $this->actingAs($patient)->get('/')
            ->assertSee('Budi Uji')
            ->assertSee(route('patient.dashboard'), false)
            ->assertSee(route('logout'), false);
    }

    // ---------------------------------------------------------------- register

    public function test_patient_can_register_and_lands_on_patient_dashboard(): void
    {
        $this->post('/register', $this->registration())->assertRedirect(route('patient.dashboard'));

        $user = User::query()->where('email', 'siti@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::Patient, $user->role);
        $this->assertFalse($user->is_admin);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertSame('081234567890', $user->patientProfile->phone);
    }

    public function test_registration_ignores_injected_role_and_admin_fields(): void
    {
        $this->post('/register', $this->registration([
            'role' => 'admin', 'is_admin' => '1', 'is_active' => '1',
        ]))->assertRedirect(route('patient.dashboard'));

        $user = User::query()->where('email', 'siti@example.com')->sole();
        $this->assertSame(Role::Patient, $user->role);
        $this->assertFalse($user->is_admin);
        $this->get('/admin')->assertForbidden();

        auth()->logout();
        $this->post('/register', $this->registration(['email' => 'dok@example.com', 'role' => 'doctor']));
        $this->assertSame(Role::Patient, User::query()->where('email', 'dok@example.com')->sole()->role);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->patient()->create(['email' => 'siti@example.com']);

        $this->post('/register', $this->registration([
            'password_confirmation' => 'Berbeda123', 'phone' => '12345',
        ]))->assertSessionHasErrors(['email', 'phone', 'password']);

        $this->post('/register', $this->registration(['email' => 'baru@example.com', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh', 'terms' => null]))
            ->assertSessionHasErrors(['password', 'terms']);

        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    // ------------------------------------------------------------------- login

    public function test_each_role_is_redirected_to_its_own_dashboard(): void
    {
        $patient = User::factory()->patient()->create(['password' => 'Patient123!']);
        $doctor = User::factory()->doctor()->create(['password' => 'Doctor123!']);
        $admin = User::factory()->admin()->create(['password' => 'Admin123!']);

        $this->post('/login', ['email' => $patient->email, 'password' => 'Patient123!'])->assertRedirect(route('patient.dashboard'));
        $this->post('/logout');
        $this->post('/login', ['email' => $doctor->email, 'password' => 'Doctor123!'])->assertRedirect(route('doctor.dashboard'));
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'Admin123!'])->assertRedirect(url('/admin'));
        $this->get('/admin')->assertOk(); // same "web" session works in Filament
    }

    public function test_role_sent_by_the_login_form_is_ignored(): void
    {
        $patient = User::factory()->patient()->create(['password' => 'Patient123!']);

        $this->post('/login', ['email' => $patient->email, 'password' => 'Patient123!', 'role' => 'admin', 'is_admin' => '1'])
            ->assertRedirect(route('patient.dashboard'));
        $this->get('/admin')->assertForbidden();
        $this->assertFalse($patient->fresh()->is_admin);
    }

    public function test_account_without_a_valid_role_is_refused(): void
    {
        $user = User::factory()->patient()->create(['password' => 'Benar12345']);
        DB::table('users')->where('id', $user->id)->update(['role' => 'superuser']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Benar12345', 'remember' => '1'])
            ->assertSessionHasErrors(['email' => 'Akun ini belum memiliki peran yang valid. Silakan hubungi admin GROWTHEDUH.']);
        $this->assertGuest();
        $this->assertSame('superuser', DB::table('users')->where('id', $user->id)->value('role'));
    }

    public function test_session_persists_across_requests(): void
    {
        $patient = User::factory()->patient()->create(['password' => 'Patient123!']);
        $this->post('/login', ['email' => $patient->email, 'password' => 'Patient123!']);

        $this->get('/pasien/dashboard')->assertOk();
        $this->get('/')->assertOk()->assertSee($patient->name);
        $this->get('/pasien/dashboard')->assertOk();
        $this->assertAuthenticatedAs($patient);
    }

    public function test_invalid_credentials_show_an_error(): void
    {
        $user = User::factory()->patient()->create(['password' => 'Benar12345']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->patient()->create(['password' => 'Benar12345']);

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'.$i]);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Benar12345'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        $user = User::factory()->patient()->inactive()->create(['password' => 'Benar12345']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Benar12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_regenerates_session_and_logout_invalidates_it(): void
    {
        $user = User::factory()->patient()->create(['password' => 'Benar12345']);

        $this->get('/login');
        $before = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'Benar12345']);
        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/pasien/dashboard')->assertRedirect(route('login'));
    }

    public function test_signed_in_users_are_sent_away_from_login_pages(): void
    {
        $patient = User::factory()->patient()->create();
        $this->actingAs($patient)->get('/login')->assertRedirect(route('patient.dashboard'));
        $this->actingAs($patient)->get('/register')->assertRedirect(route('patient.dashboard'));
    }

    // ----------------------------------------------------------- authorization

    public function test_guests_are_redirected_to_the_right_login(): void
    {
        $this->get('/pasien/dashboard')->assertRedirect(route('login'));
        $this->get('/dokter/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->put('/akun/kata-sandi')->assertRedirect(route('login'));
    }

    public function test_roles_cannot_open_each_others_areas(): void
    {
        $patient = User::factory()->patient()->create();
        $doctor = User::factory()->doctor()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($patient)->get('/pasien/dashboard')->assertOk();
        $this->actingAs($patient)->get('/dokter/dashboard')->assertForbidden();
        $this->actingAs($patient)->put('/dokter/profil', ['name' => 'X', 'email' => $patient->email])->assertForbidden();
        $this->actingAs($patient)->get('/admin')->assertForbidden();

        $this->actingAs($doctor)->get('/dokter/dashboard')->assertOk();
        $this->actingAs($doctor)->get('/pasien/dashboard')->assertForbidden();
        $this->actingAs($doctor)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/pasien/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/dokter/dashboard')->assertForbidden();
    }

    public function test_unverified_and_rejected_doctors_cannot_log_in(): void
    {
        $pending = User::factory()->doctor(VerificationStatus::Pending)->create(['password' => 'Doctor123!']);
        $rejected = User::factory()->doctor(VerificationStatus::Rejected)->create(['password' => 'Doctor123!']);

        $this->post('/login', ['email' => $pending->email, 'password' => 'Doctor123!'])
            ->assertSessionHasErrors(['email' => 'Akun psikolog Anda masih menunggu verifikasi admin GROWTHEDUH. Anda dapat masuk setelah akun diverifikasi.']);
        $this->assertGuest();

        $this->post('/login', ['email' => $rejected->email, 'password' => 'Doctor123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_approval_by_admin_lets_the_doctor_in_and_revoking_signs_them_out(): void
    {
        $doctor = User::factory()->doctor(VerificationStatus::Pending)->create(['password' => 'Doctor123!']);
        $this->post('/login', ['email' => $doctor->email, 'password' => 'Doctor123!'])->assertSessionHasErrors('email');

        $doctor->doctorProfile->approve();
        $this->post('/login', ['email' => $doctor->email, 'password' => 'Doctor123!'])->assertRedirect(route('doctor.dashboard'));
        $this->get('/dokter/dashboard')->assertOk();

        $doctor->doctorProfile->reject();
        $this->get('/dokter/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $patient = User::factory()->patient()->create();
        $this->actingAs($patient)->get('/pasien/dashboard')->assertOk();

        $patient->forceFill(['is_active' => false])->save();
        $this->get('/pasien/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_open_the_panel(): void
    {
        $admin = User::factory()->admin()->inactive()->create();
        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    // ------------------------------------------------------------------ profile

    public function test_patient_can_update_profile_but_not_their_role(): void
    {
        $patient = User::factory()->patient()->create();

        $this->actingAs($patient)->put('/pasien/profil', [
            'name' => 'Nama Baru', 'email' => 'baru@example.com', 'phone' => '+6281299998888',
            'birth_date' => '1995-04-12', 'city' => 'Bandung', 'role' => 'admin', 'is_admin' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $patient->refresh();
        $this->assertSame('Nama Baru', $patient->name);
        $this->assertSame('baru@example.com', $patient->email);
        $this->assertSame('+6281299998888', $patient->patientProfile->phone);
        $this->assertSame('1995-04-12', $patient->patientProfile->birth_date->format('Y-m-d'));
        $this->assertSame('Bandung', $patient->patientProfile->city);
        $this->assertSame(Role::Patient, $patient->role);
        $this->assertFalse($patient->is_admin);
    }

    public function test_doctor_can_update_profile_and_photo_but_not_verification(): void
    {
        Storage::fake('uploads');
        $doctor = User::factory()->doctor()->create();
        $doctor->doctorProfile->forceFill(['specialization' => 'Psikologi Klinis', 'license_number' => 'SIP-1'])->save();

        $this->actingAs($doctor)->put('/dokter/profil', [
            'name' => 'Dr. Baru', 'email' => $doctor->email, 'phone' => '081211112222',
            'photo' => UploadedFile::fake()->image('foto.jpg', 300, 300),
            'specialization' => 'Diubah', 'license_number' => 'PALSU', 'verification_status' => 'approved', 'role' => 'admin',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $doctor->refresh();
        $profile = $doctor->doctorProfile;
        $this->assertSame('Dr. Baru', $doctor->name);
        $this->assertSame('081211112222', $profile->phone);
        $this->assertSame('Psikologi Klinis', $profile->specialization);
        $this->assertSame('SIP-1', $profile->license_number);
        $this->assertSame(Role::Doctor, $doctor->role);
        Storage::disk('uploads')->assertExists($profile->photo_path);

        $old = $profile->photo_path;
        $this->actingAs($doctor)->put('/dokter/profil', ['name' => 'Dr. Baru', 'email' => $doctor->email, 'remove_photo' => '1']);
        $this->assertNull($doctor->doctorProfile->fresh()->photo_path);
        Storage::disk('uploads')->assertMissing($old);
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $patient = User::factory()->patient()->create(['password' => 'Lama12345']);

        $this->actingAs($patient)->put('/akun/kata-sandi', [
            'current_password' => 'salah', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->actingAs($patient)->put('/akun/kata-sandi', [
            'current_password' => 'Lama12345', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Baru12345', $patient->fresh()->password));
    }

    // ----------------------------------------------------------- password reset

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $doctor = User::factory()->doctor()->create();

        $this->post('/lupa-kata-sandi', ['email' => $doctor->email])->assertSessionHas('status');
        // Unknown emails get the same answer (no account enumeration).
        $this->post('/lupa-kata-sandi', ['email' => 'tidak-ada@example.com'])->assertSessionHas('status')->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentTo($doctor, ResetPassword::class, function (ResetPassword $n) use (&$token, $doctor) {
            $token = $n->token;
            $mail = $n->toMail($doctor);
            $this->assertStringContainsString('/reset-kata-sandi/', $mail->actionUrl);

            return true;
        });

        $this->get('/reset-kata-sandi/'.$token.'?email='.urlencode($doctor->email))->assertOk();
        $this->post('/reset-kata-sandi', [
            'token' => $token, 'email' => $doctor->email, 'password' => 'BaruSekali1', 'password_confirmation' => 'BaruSekali1',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('BaruSekali1', $doctor->fresh()->password));

        $this->post('/reset-kata-sandi', [
            'token' => 'token-salah', 'email' => $doctor->email, 'password' => 'LagiBaru12', 'password_confirmation' => 'LagiBaru12',
        ])->assertSessionHasErrors('email');
    }

    // ------------------------------------------------------- legacy compatibility

    public function test_legacy_is_admin_flag_still_creates_admins(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->assertSame(Role::Admin, $admin->fresh()->role);

        $this->artisan('admin:create', ['email' => 'baru-admin@example.com', '--password' => 'PanjangSekali1'])->assertSuccessful();
        $created = User::query()->where('email', 'baru-admin@example.com')->sole();
        $this->assertTrue($created->is_admin);
        $this->assertSame(Role::Admin, $created->role);
    }

    // ------------------------------------------------------------------ seeders

    public function test_dummy_seeder_creates_working_accounts_without_duplicates(): void
    {
        $other = User::factory()->patient()->create(['email' => 'orang-lain@example.com', 'name' => 'Tetap']);

        $this->seed(DummyUserSeeder::class);
        $this->seed(DummyUserSeeder::class);

        $this->assertSame(4, User::query()->count());
        $this->assertSame('Tetap', $other->fresh()->name);

        $admin = User::query()->where('email', 'admin@growtheduh.test')->sole();
        $doctor = User::query()->where('email', 'doctor@growtheduh.test')->sole();
        $patient = User::query()->where('email', 'patient@growtheduh.test')->sole();

        $this->assertTrue($admin->is_admin);
        $this->assertTrue($doctor->isVerifiedDoctor());
        $this->assertSame('Clinical Psychology', $doctor->doctorProfile->specialization);
        $this->assertSame('081234567890', $patient->patientProfile->phone);

        $this->post('/login', ['email' => 'patient@growtheduh.test', 'password' => 'Patient123!'])->assertRedirect(route('patient.dashboard'));
        $this->get('/pasien/dashboard')->assertOk()->assertSee('Budi Santoso');
        $this->post('/logout');
        $this->post('/login', ['email' => 'doctor@growtheduh.test', 'password' => 'Doctor123!'])->assertRedirect(route('doctor.dashboard'));
        $this->get('/dokter/dashboard')->assertOk()->assertSee('Dr. Andi Pratama')->assertSee('Clinical Psychology');
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@growtheduh.test', 'password' => 'Admin123!'])->assertRedirect(url('/admin'));
        $this->get('/admin')->assertOk();
    }

    public function test_dummy_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        (new DummyUserSeeder)->run();
        $this->assertFalse(User::query()->where('email', 'admin@growtheduh.test')->exists());
    }
}
