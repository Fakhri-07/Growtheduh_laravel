<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Doctor\DashboardController as DoctorDashboardController;
use App\Http\Controllers\Patient\CounselingController as PatientCounselingController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\MembershipController as PatientMembershipController;
use App\Http\Controllers\Patient\PaymentController as PatientPaymentController;
use App\Http\Controllers\Patient\ReviewController as PatientReviewController;
use App\Http\Controllers\Patient\TransactionController as PatientTransactionController;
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

/*
 | Accounts. ONE login (/login) for patients, psychologists and admins; the
 | database role decides the dashboard. /admin/login (Filament) stays only as
 | a fallback. Patients register publicly; psychologists are created by an admin.
 */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,10')->name('register.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:10,10')->name('password.update');
});

// Old psychologist login address → the unified login.
Route::redirect('/dokter/login', '/login', 301);

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])
        ->middleware(['role:patient,doctor', 'throttle:10,1'])->name('account.password');

    Route::prefix('pasien')->name('patient.')->middleware('role:patient')->group(function () {
        Route::redirect('/', '/pasien/dashboard')->name('index');
        Route::get('/dashboard', [PatientDashboardController::class, 'show'])->name('dashboard');
        Route::put('/profil', [PatientDashboardController::class, 'update'])->name('profile.update');

        // Write a review about a verified psychologist + own review history.
        // Max 5 submissions per 10 minutes per patient.
        Route::get('/ulasan', [PatientReviewController::class, 'index'])->name('reviews.index');
        Route::post('/ulasan', [PatientReviewController::class, 'store'])->middleware('throttle:5,10')->name('reviews.store');

        // Membership: status + one-time Premium purchase (SIMULATED payment).
        Route::get('/membership', [PatientMembershipController::class, 'index'])->name('membership.index');
        Route::post('/membership/beli', [PatientMembershipController::class, 'checkout'])->middleware('throttle:20,10')->name('membership.checkout');

        // Counseling booking.
        Route::get('/konseling', [PatientCounselingController::class, 'index'])->name('counseling.index');
        Route::get('/konseling/pesan', [PatientCounselingController::class, 'create'])->name('counseling.create');
        Route::post('/konseling/pesan', [PatientCounselingController::class, 'store'])->middleware('throttle:20,10')->name('counseling.store');
        Route::get('/konseling/{reference}', [PatientCounselingController::class, 'show'])->name('counseling.show');

        // Simulated payment ("Bayar Sekarang") + transaction history.
        Route::get('/pembayaran/{reference}', [PatientPaymentController::class, 'show'])->name('payments.show');
        Route::post('/pembayaran/{reference}/bayar', [PatientPaymentController::class, 'pay'])->middleware('throttle:30,10')->name('payments.pay');
        Route::post('/pembayaran/{reference}/batal', [PatientPaymentController::class, 'cancel'])->middleware('throttle:30,10')->name('payments.cancel');
        Route::get('/transaksi', [PatientTransactionController::class, 'index'])->name('transactions.index');
    });

    Route::prefix('dokter')->name('doctor.')->middleware(['role:doctor', 'doctor.verified'])->group(function () {
        Route::redirect('/', '/dokter/dashboard')->name('index');
        Route::get('/dashboard', [DoctorDashboardController::class, 'show'])->name('dashboard');
        Route::put('/profil', [DoctorDashboardController::class, 'update'])->name('profile.update');
        // The psychologist adds a Zoom / Google Meet link to their own confirmed booking.
        Route::put('/booking/{reference}/tautan', [DoctorDashboardController::class, 'meeting'])->name('bookings.meeting');
    });
});
