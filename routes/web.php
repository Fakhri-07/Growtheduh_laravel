<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Doctor\DashboardController as DoctorDashboardController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/tentang-kami', 'about')->name('about');
    Route::get('/layanan', 'services')->name('services.index');
    Route::get('/layanan/{service}', 'service')->name('services.show');
    Route::get('/tim', 'team')->name('team.index');
    Route::get('/tim/{member}', 'member')->name('team.show');
    Route::get('/artikel', 'articles')->name('articles.index');
    Route::get('/artikel/{article}', 'article')->name('articles.show');
    Route::get('/ulasan', 'reviews')->name('reviews.index');
    Route::get('/kontak', 'contact')->name('contact');
    Route::get('/kebijakan-privasi', 'privacy')->name('privacy');
    Route::get('/syarat-layanan', 'terms')->name('terms');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots')->name('robots');
});

// Max 3 review submissions per 10 minutes per visitor (IP).
Route::post('/ulasan', [ReviewController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('reviews.store');

/*
 | Accounts. Admins keep using the Filament panel at /admin (its own login).
 | Patients register publicly; psychologist accounts are created by an admin.
 */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/dokter/login', [LoginController::class, 'createDoctor'])->name('doctor.login');
    Route::post('/dokter/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('doctor.login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,10')->name('register.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:10,10')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])
        ->middleware(['role:patient,doctor', 'throttle:10,1'])->name('account.password');

    Route::prefix('pasien')->name('patient.')->middleware('role:patient')->group(function () {
        Route::redirect('/', '/pasien/dashboard')->name('index');
        Route::get('/dashboard', [PatientDashboardController::class, 'show'])->name('dashboard');
        Route::put('/profil', [PatientDashboardController::class, 'update'])->name('profile.update');
    });

    Route::prefix('dokter')->name('doctor.')->middleware('role:doctor')->group(function () {
        Route::get('/menunggu-verifikasi', [DoctorDashboardController::class, 'pending'])->name('pending');

        Route::middleware('doctor.verified')->group(function () {
            Route::redirect('/', '/dokter/dashboard')->name('index');
            Route::get('/dashboard', [DoctorDashboardController::class, 'show'])->name('dashboard');
            Route::put('/profil', [DoctorDashboardController::class, 'update'])->name('profile.update');
        });
    });
});
