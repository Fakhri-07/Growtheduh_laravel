<?php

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
