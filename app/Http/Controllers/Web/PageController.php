<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\VenueRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class PageController extends Controller
{
    public function home(): View
    {
        $venues = VenueRepository::publicList();
        $stats = VenueRepository::stats();
        $bookingStats = BookingRepository::adminStats();

        return view('home', [
            'title' => 'Book futsal courts across Nepal',
            'featuredVenues' => VenueRepository::featured(3),
            'cities' => array_values(array_unique(array_column($venues, 'city'))),
            'venueCount' => $stats['approved'],
            'bookingCount' => $bookingStats['total_bookings'],
            'citiesCount' => count(array_unique(array_column($venues, 'city'))),
        ]);
    }

    public function venues(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $city = trim((string) $request->query('city', ''));
        $venues = VenueRepository::publicList($q, $city);

        return view('venues.index', [
            'title' => 'Find a futsal venue',
            'venues' => $venues,
            'cities' => VenueRepository::cities(),
            'filters' => ['q' => $q, 'city' => $city],
        ]);
    }

    public function venueShow(string $slug): View
    {
        $venue = VenueRepository::findApprovedBySlug($slug);

        if ($venue === null) {
            abort(404);
        }

        $venue = VenueRepository::details($venue);
        $courts = array_values(array_filter(
            $venue['courts'],
            static fn (array $court): bool => $court['status'] === 'active'
        ));
        $maxDate = now()->addDays((int) config('booking.max_advance_days', 60))->toDateString();
        $loginUrl = '/login?next='.rawurlencode('/venues/'.$venue['slug']);

        return view('venues.show', [
            'title' => $venue['name'],
            'venue' => $venue,
            'courts' => $courts,
            'maxDate' => $maxDate,
            'loginUrl' => $loginUrl,
        ]);
    }

    public function login(Request $request): View|RedirectResponse
    {
        $current = web_user();

        if ($current !== null) {
            return redirect(role_home($current['role']));
        }

        $next = $this->safeNext((string) $request->query('next', ''));
        $venueCount = (int) VenueRepository::stats()['approved'];

        return view('auth.login', [
            'title' => 'Log in',
            'next' => $next,
            'venueCount' => $venueCount,
        ]);
    }

    public function register(Request $request): View|RedirectResponse
    {
        $current = web_user();

        if ($current !== null) {
            return redirect(role_home($current['role']));
        }

        return view('auth.register', [
            'title' => 'Create an account',
            'selectedRole' => $request->query('role') === 'owner' ? 'owner' : 'customer',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        flash('success', 'You have been logged out.');

        return redirect('/');
    }

    public function checkout(string $reference): View|RedirectResponse
    {
        $user = require_web_user();
        BookingRepository::expireHolds();
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            abort(404);
        }

        if (! $this->canAccess($booking, $user)) {
            abort(403);
        }

        if (in_array($booking['status'], ['confirmed', 'completed'], true)) {
            return redirect('/bookings/'.$booking['reference']);
        }

        if (in_array($booking['status'], ['expired', 'cancelled'], true)) {
            flash('error', 'That booking hold has ended. Please choose a slot again.');

            return redirect('/dashboard');
        }

        $secondsLeft = max(0, strtotime((string) $booking['expires_at']) - time());

        return view('checkout.show', [
            'title' => 'Complete your booking',
            'booking' => $booking,
            'payments' => PaymentRepository::forBooking((int) $booking['id']),
            'secondsLeft' => $secondsLeft,
            'mockEnabled' => (bool) config('payments.mock_enabled', true),
        ]);
    }

    public function bookingShow(Request $request, string $reference): View
    {
        $user = require_web_user();
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            abort(404);
        }

        if (! $this->canAccess($booking, $user)) {
            abort(403);
        }

        $canSeeCommission = $user['role'] === 'admin'
            || ($user['role'] === 'owner' && (int) $booking['owner_id'] === (int) $user['id']);

        if (! $canSeeCommission) {
            unset(
                $booking['commission_rate'],
                $booking['commission_amount'],
                $booking['venue_net_amount'],
                $booking['commission_status']
            );
        }

        return view('bookings.show', [
            'title' => 'Booking '.$booking['reference'],
            'booking' => $booking,
            'payments' => PaymentRepository::forBooking((int) $booking['id']),
            'canSeeCommission' => $canSeeCommission,
            'paid' => $request->has('paid'),
        ]);
    }

    public function mockPayment(string $id): View|RedirectResponse
    {
        $user = require_web_user();
        $payment = PaymentRepository::find((int) $id);

        if ($payment === null || $payment['gateway'] !== 'mock') {
            abort(404);
        }

        if ((int) $payment['customer_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
            abort(403);
        }

        $booking = BookingRepository::findById((int) $payment['booking_id']);

        if ($booking === null) {
            abort(404);
        }

        if ($payment['status'] === 'success' || $booking['status'] === 'confirmed') {
            return redirect('/bookings/'.$booking['reference']);
        }

        return view('payment.mock', [
            'title' => 'Test payment',
            'payment' => $payment,
            'booking' => $booking,
            'secondsLeft' => max(0, strtotime((string) $booking['expires_at']) - time()),
        ]);
    }

    /**
     * @param  array<string, mixed>  $booking
     * @param  array<string, mixed>  $user
     */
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

        if (! str_starts_with($next, '/') || str_starts_with($next, '//') || str_starts_with($next, '/login')) {
            return '';
        }

        return $next;
    }
}
