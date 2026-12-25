<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Repositories\BookingRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Repositories\VenueRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function customer(): View
    {
        $user = require_web_user(['customer']);
        BookingRepository::expireHolds();
        $bookings = BookingRepository::forCustomer((int) $user['id']);

        foreach ($bookings as &$booking) {
            unset(
                $booking['commission_rate'],
                $booking['commission_amount'],
                $booking['venue_net_amount'],
                $booking['commission_status']
            );
        }
        unset($booking);

        $upcoming = array_values(array_filter(
            $bookings,
            static fn (array $booking): bool => in_array($booking['status'], ['pending', 'confirmed'], true)
                && strtotime($booking['booking_date'].' '.$booking['end_time']) >= time()
        ));

        $upcomingReferences = array_column($upcoming, 'reference');
        $history = array_values(array_filter(
            $bookings,
            static fn (array $booking): bool => ! in_array($booking['reference'], $upcomingReferences, true)
        ));

        return view('dashboard.customer', [
            'title' => 'My dashboard',
            'stats' => BookingRepository::customerStats((int) $user['id']),
            'upcoming' => $upcoming,
            'history' => $history,
        ]);
    }

    public function owner(Request $request): View
    {
        $user = require_web_user(['owner']);
        BookingRepository::expireHolds();

        $statuses = ['pending', 'confirmed', 'completed', 'cancelled', 'expired'];
        $statusFilter = trim((string) $request->query('status', ''));

        if (! in_array($statusFilter, $statuses, true)) {
            $statusFilter = '';
        }

        $bookings = BookingRepository::forOwner((int) $user['id'], 50, $statusFilter);
        $venues = VenueRepository::forOwner((int) $user['id']);

        return view('dashboard.owner', [
            'title' => 'Venue owner dashboard',
            'stats' => BookingRepository::ownerStats((int) $user['id']),
            'venues' => $venues,
            'bookings' => $bookings,
            'statusFilter' => $statusFilter,
            'statuses' => $statuses,
            'commissionRate' => SettingRepository::commissionRate(),
        ]);
    }

    public function admin(): View
    {
        require_web_user(['admin']);
        BookingRepository::expireHolds();

        return view('dashboard.admin', [
            'title' => 'Platform admin dashboard',
            'stats' => BookingRepository::adminStats(),
            'userStats' => UserRepository::counts(),
            'venueStats' => VenueRepository::stats(),
            'pendingVenues' => VenueRepository::pendingWithOwners(),
            'venuePerformance' => BookingRepository::venuePerformance(),
            'recentBookings' => BookingRepository::recentAll(10),
            'users' => UserRepository::all(),
            'commissionRate' => SettingRepository::commissionRate(),
        ]);
    }
}
