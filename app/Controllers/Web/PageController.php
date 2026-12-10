<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\VenueRepository;

final class PageController
{
    public function home(): void
    {
        $venues = VenueRepository::publicList();
        $stats = VenueRepository::stats();
        $bookingStats = BookingRepository::adminStats();

        View::render('home', [
            'title' => 'Book futsal courts across Nepal',
            'featuredVenues' => VenueRepository::featured(3),
            'cities' => array_values(array_unique(array_column($venues, 'city'))),
            'venueCount' => $stats['approved'],
            'bookingCount' => $bookingStats['total_bookings'],
            'citiesCount' => count(array_unique(array_column($venues, 'city'))),
        ]);
    }

    public function venues(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $city = trim((string) ($_GET['city'] ?? ''));
        $venues = VenueRepository::publicList($q, $city);

        View::render('venues/index', [
            'title' => 'Find a futsal venue',
            'venues' => $venues,
            'cities' => VenueRepository::cities(),
            'filters' => ['q' => $q, 'city' => $city],
        ]);
    }

    public function venueShow(string $slug): void
    {
        $venue = VenueRepository::findApprovedBySlug($slug);

        if ($venue === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Venue not found'], 'app');
            return;
        }

        $venue = VenueRepository::details($venue);
        $courts = array_values(array_filter(
            $venue['courts'],
            static fn (array $court): bool => $court['status'] === 'active'
        ));
        $user = Auth::user();
        $maxDate = date('Y-m-d', strtotime('+' . (int) config('booking.max_advance_days', 60) . ' days'));
        $loginUrl = '/login?next=' . rawurlencode('/venues/' . $venue['slug']);

        View::render('venues/show', [
            'title' => $venue['name'],
            'venue' => $venue,
            'courts' => $courts,
            'user' => $user,
            'maxDate' => $maxDate,
            'loginUrl' => $loginUrl,
        ]);
    }

    public function login(): void
    {
        if (Auth::check()) {
            Response::redirect(role_home(Auth::user()['role']));
        }

        $next = $this->safeNext((string) ($_GET['next'] ?? ''));

        View::render('auth/login', [
            'title' => 'Log in',
            'next' => $next,
        ]);
    }

    public function register(): void
    {
        if (Auth::check()) {
            Response::redirect(role_home(Auth::user()['role']));
        }

        View::render('auth/register', [
            'title' => 'Create an account',
        ]);
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been logged out.');
        Response::redirect('/');
    }

    public function checkout(string $reference): void
    {
        $user = Auth::requirePage();
        BookingRepository::expireHolds();
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Booking not found'], 'app');
            return;
        }

        if (!$this->canAccess($booking, $user)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied'], 'app');
            return;
        }

        if (in_array($booking['status'], ['confirmed', 'completed'], true)) {
            Response::redirect('/bookings/' . $booking['reference']);
        }

        if (in_array($booking['status'], ['expired', 'cancelled'], true)) {
            flash('error', 'That booking hold has ended. Please choose a slot again.');
            Response::redirect('/dashboard');
        }

        $payments = PaymentRepository::forBooking((int) $booking['id']);
        $secondsLeft = max(0, strtotime((string) $booking['expires_at']) - time());

        View::render('checkout/show', [
            'title' => 'Complete your booking',
            'booking' => $booking,
            'payments' => $payments,
            'secondsLeft' => $secondsLeft,
            'mockEnabled' => (bool) config('payments.mock_enabled', true),
        ]);
    }

    public function bookingShow(string $reference): void
    {
        $user = Auth::requirePage();
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Booking not found'], 'app');
            return;
        }

        if (!$this->canAccess($booking, $user)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied'], 'app');
            return;
        }

        $canSeeCommission = $user['role'] === 'admin'
            || ($user['role'] === 'owner' && (int) $booking['owner_id'] === (int) $user['id']);

        if (!$canSeeCommission) {
            unset(
                $booking['commission_rate'],
                $booking['commission_amount'],
                $booking['venue_net_amount'],
                $booking['commission_status']
            );
        }

        View::render('bookings/show', [
            'title' => 'Booking ' . $booking['reference'],
            'booking' => $booking,
            'payments' => PaymentRepository::forBooking((int) $booking['id']),
            'canSeeCommission' => $canSeeCommission,
        ]);
    }

    public function mockPayment(string $id): void
    {
        $user = Auth::requirePage();
        $payment = PaymentRepository::find((int) $id);

        if ($payment === null || $payment['gateway'] !== 'mock') {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Payment not found'], 'app');
            return;
        }

        if ((int) $payment['customer_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied'], 'app');
            return;
        }

        $booking = BookingRepository::findById((int) $payment['booking_id']);

        if ($booking === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Booking not found'], 'app');
            return;
        }

        if ($payment['status'] === 'success' || $booking['status'] === 'confirmed') {
            Response::redirect('/bookings/' . $booking['reference']);
        }

        View::render('payment/mock', [
            'title' => 'Test payment',
            'payment' => $payment,
            'booking' => $booking,
            'secondsLeft' => max(0, strtotime((string) $booking['expires_at']) - time()),
        ]);
    }

    private function canAccess(array $booking, array $user): bool
    {
        return (int) $booking['customer_id'] === (int) $user['id']
            || (int) $booking['owner_id'] === (int) $user['id']
            || $user['role'] === 'admin';
    }

    private function safeNext(string $next): string
    {
        if ($next === '') {
            return '';
        }

        if (!str_starts_with($next, '/') || str_starts_with($next, '//') || str_starts_with($next, '/login')) {
            return '';
        }

        return $next;
    }
}
