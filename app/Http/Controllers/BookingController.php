<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\SubmitBooking;
use App\Enums\EventType;
use App\Http\Requests\StoreBookingRequest;
use App\Services\BookingAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Show customers the booking form. Owner and staff book on a customer's
     * behalf, so they get the back-office form instead.
     */
    public function create(Request $request, BookingAvailability $availability): View|RedirectResponse
    {
        $customer = $request->user();

        if ($customer->isBackOffice()) {
            return redirect()->route('admin.bookings.create');
        }

        $eventTypes = EventType::cases();
        $earliestDate = $availability->earliestBookableDate()->toDateString();
        $latestDate = $availability->latestBookableDate()->toDateString();
        $maxGuests = (int) config('lekobosi.bookings.max_guests');

        return view('site.booking', compact('eventTypes', 'earliestDate', 'latestDate', 'maxGuests', 'customer'));
    }

    /**
     * Store a booking request and show it on the customer's dashboard.
     */
    public function store(StoreBookingRequest $request, SubmitBooking $submitBooking): RedirectResponse
    {
        $booking = $submitBooking->handle($request->bookingDetails(), $request->user());

        return redirect()
            ->route('customer.dashboard')
            ->with('status', "We've received your booking request. Your reference is {$booking->reference}. Your date is not held until the owner approves it.");
    }
}
