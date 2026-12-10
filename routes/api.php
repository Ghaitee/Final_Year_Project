<?php

declare(strict_types=1);

use App\Controllers\Api\AdminController;
use App\Controllers\Api\AuthController;
use App\Controllers\Api\AvailabilityController;
use App\Controllers\Api\BookingController;
use App\Controllers\Api\CustomerDashboardController;
use App\Controllers\Api\OwnerController;
use App\Controllers\Api\PaymentController;
use App\Controllers\Api\SystemController;
use App\Controllers\Api\VenueController;

/** @var App\Core\Router $router */

$router->get('/api/health', [SystemController::class, 'health']);

$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->get('/api/auth/me', [AuthController::class, 'me']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);

$router->get('/api/venues', [VenueController::class, 'index']);
$router->get('/api/venues/{slug}', [VenueController::class, 'show']);
$router->get('/api/courts/{courtId}/availability', [AvailabilityController::class, 'show']);

$router->get('/api/customer/dashboard', [CustomerDashboardController::class, 'show']);

$router->get('/api/bookings', [BookingController::class, 'index']);
$router->post('/api/bookings', [BookingController::class, 'store']);
$router->get('/api/bookings/{reference}', [BookingController::class, 'show']);
$router->post('/api/bookings/{reference}/cancel', [BookingController::class, 'cancel']);

$router->post('/api/payments/initiate', [PaymentController::class, 'initiate']);
$router->get('/api/payments/{id}', [PaymentController::class, 'show']);
$router->post('/api/payments/mock/{id}/complete', [PaymentController::class, 'mockComplete']);
$router->match(['GET', 'POST'], '/api/payments/callback/{gateway}', [PaymentController::class, 'callback']);

$router->get('/api/owner/dashboard', [OwnerController::class, 'dashboard']);
$router->get('/api/owner/venues', [OwnerController::class, 'venues']);
$router->post('/api/owner/venues', [OwnerController::class, 'storeVenue']);
$router->patch('/api/owner/venues/{id}', [OwnerController::class, 'updateVenue']);
$router->post('/api/owner/venues/{venueId}/courts', [OwnerController::class, 'storeCourt']);
$router->patch('/api/owner/courts/{id}', [OwnerController::class, 'updateCourt']);
$router->post('/api/owner/courts/{courtId}/pricing', [OwnerController::class, 'storePricing']);
$router->get('/api/owner/bookings', [OwnerController::class, 'bookings']);
$router->patch('/api/owner/bookings/{id}', [OwnerController::class, 'updateBookingStatus']);

$router->get('/api/admin/dashboard', [AdminController::class, 'dashboard']);
$router->get('/api/admin/venues', [AdminController::class, 'venues']);
$router->patch('/api/admin/venues/{id}/approval', [AdminController::class, 'approval']);
$router->get('/api/admin/users', [AdminController::class, 'users']);
$router->patch('/api/admin/users/{id}/status', [AdminController::class, 'updateUserStatus']);
$router->get('/api/admin/settings', [AdminController::class, 'settings']);
$router->put('/api/admin/settings/commission', [AdminController::class, 'updateCommission']);
