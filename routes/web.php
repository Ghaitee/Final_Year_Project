<?php

declare(strict_types=1);

use App\Controllers\Web\DashboardController;
use App\Controllers\Web\PageController;

/** @var App\Core\Router $router */

$router->get('/', [PageController::class, 'home']);
$router->get('/venues', [PageController::class, 'venues']);
$router->get('/venues/{slug}', [PageController::class, 'venueShow']);
$router->get('/login', [PageController::class, 'login']);
$router->get('/register', [PageController::class, 'register']);
$router->post('/logout', [PageController::class, 'logout']);

$router->get('/dashboard', [DashboardController::class, 'customer']);
$router->get('/owner/dashboard', [DashboardController::class, 'owner']);
$router->get('/admin/dashboard', [DashboardController::class, 'admin']);

$router->get('/checkout/{reference}', [PageController::class, 'checkout']);
$router->get('/bookings/{reference}', [PageController::class, 'bookingShow']);
$router->get('/payment/mock/{id}', [PageController::class, 'mockPayment']);
