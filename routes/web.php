<?php

use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PageController;
use App\Http\Middleware\ResolveApiUser;
use App\Http\Middleware\VerifyApiCsrf;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/venues', [PageController::class, 'venues'])->name('venues.index');
Route::get('/venues/{slug}', [PageController::class, 'venueShow'])->name('venues.show');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');
Route::post('/logout', [PageController::class, 'logout'])->name('logout');

Route::get('/dashboard', [DashboardController::class, 'customer'])->name('dashboard');
Route::get('/owner/dashboard', [DashboardController::class, 'owner'])->name('owner.dashboard');
Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');

Route::get('/checkout/{reference}', [PageController::class, 'checkout'])->name('checkout');
Route::get('/bookings/{reference}', [PageController::class, 'bookingShow'])->name('bookings.show');
Route::get('/payment/mock/{id}', [PageController::class, 'mockPayment'])->name('payment.mock');

// API routes share the web middleware group so browser sessions and CSRF work.
// The custom middleware below resolves bearer tokens, then enforces CSRF only
// for session-authenticated API mutations.
Route::middleware([ResolveApiUser::class, VerifyApiCsrf::class])->group(function () {
    require __DIR__.'/api.php';
});
