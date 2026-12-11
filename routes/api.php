<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CustomerDashboardController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\VenueController;
use Illuminate\Support\Facades\Route;

Route::get('/api/health', [SystemController::class, 'health']);

Route::post('/api/auth/register', [AuthController::class, 'register']);
Route::post('/api/auth/login', [AuthController::class, 'login']);
Route::get('/api/auth/me', [AuthController::class, 'me']);
Route::post('/api/auth/logout', [AuthController::class, 'logout']);

Route::get('/api/venues', [VenueController::class, 'index']);
Route::get('/api/venues/{slug}', [VenueController::class, 'show']);
Route::get('/api/courts/{courtId}/availability', [AvailabilityController::class, 'show']);

Route::get('/api/customer/dashboard', [CustomerDashboardController::class, 'show']);

Route::get('/api/bookings', [BookingController::class, 'index']);
Route::post('/api/bookings', [BookingController::class, 'store']);
Route::get('/api/bookings/{reference}', [BookingController::class, 'show']);
Route::post('/api/bookings/{reference}/cancel', [BookingController::class, 'cancel']);

Route::post('/api/payments/initiate', [PaymentController::class, 'initiate']);
Route::get('/api/payments/{id}', [PaymentController::class, 'show']);
Route::post('/api/payments/mock/{id}/complete', [PaymentController::class, 'mockComplete']);
Route::match(['GET', 'POST'], '/api/payments/callback/{gateway}', [PaymentController::class, 'callback']);

Route::get('/api/owner/dashboard', [OwnerController::class, 'dashboard']);
Route::get('/api/owner/venues', [OwnerController::class, 'venues']);
Route::post('/api/owner/venues', [OwnerController::class, 'storeVenue']);
Route::patch('/api/owner/venues/{id}', [OwnerController::class, 'updateVenue']);
Route::put('/api/owner/venues/{id}/hours', [OwnerController::class, 'updateHours']);
Route::post('/api/owner/venues/{venueId}/courts', [OwnerController::class, 'storeCourt']);
Route::patch('/api/owner/courts/{id}', [OwnerController::class, 'updateCourt']);
Route::post('/api/owner/courts/{courtId}/pricing', [OwnerController::class, 'storePricing']);
Route::patch('/api/owner/courts/{courtId}/pricing/{ruleId}', [OwnerController::class, 'updatePricing']);
Route::get('/api/owner/bookings', [OwnerController::class, 'bookings']);
Route::patch('/api/owner/bookings/{id}', [OwnerController::class, 'updateBookingStatus']);

Route::get('/api/admin/dashboard', [AdminController::class, 'dashboard']);
Route::get('/api/admin/venues', [AdminController::class, 'venues']);
Route::patch('/api/admin/venues/{id}/approval', [AdminController::class, 'approval']);
Route::put('/api/admin/venues/{id}/commission', [AdminController::class, 'updateVenueCommission']);
Route::get('/api/admin/users', [AdminController::class, 'users']);
Route::patch('/api/admin/users/{id}/status', [AdminController::class, 'updateUserStatus']);
Route::get('/api/admin/settings', [AdminController::class, 'settings']);
Route::put('/api/admin/settings/commission', [AdminController::class, 'updateCommission']);
