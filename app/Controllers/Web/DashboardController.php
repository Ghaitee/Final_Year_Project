<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Repositories\VenueRepository;

final class DashboardController
{
    public function customer(): void
    {
        $user = Auth::requirePage(['customer']);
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
                && strtotime($booking['booking_date'] . ' ' . $booking['end_time']) >= time()
        ));

        $history = array_values(array_filter(
            $bookings,
            static fn (array $booking): bool => !in_array($booking, $upcoming, true)
        ));

        View::render('dashboard/customer', [
            'title' => 'My dashboard',
            'stats' => BookingRepository::customerStats((int) $user['id']),
            'upcoming' => $upcoming,
            'history' => $history,
        ]);
    }

    public function owner(): void
    {
        $user = Auth::requirePage(['owner']);
        BookingRepository::expireHolds();
        $bookings = BookingRepository::forOwner((int) $user['id'], 50);
        $venues = VenueRepository::forOwner((int) $user['id']);

        View::render('dashboard/owner', [
            'title' => 'Venue owner dashboard',
            'stats' => BookingRepository::ownerStats((int) $user['id']),
            'venues' => $venues,
            'bookings' => $bookings,
            'commissionRate' => SettingRepository::commissionRate(),
        ]);
    }

    public function admin(): void
    {
        $user = Auth::requirePage(['admin']);
        BookingRepository::expireHolds();

        View::render('dashboard/admin', [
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
