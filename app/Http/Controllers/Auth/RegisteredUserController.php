<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterCustomer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Support\BookingIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $wantsToBook = BookingIntent::matches($request->session()->get('url.intended'));

        return view('site.register', compact('wantsToBook'));
    }

    /**
     * Handle an incoming registration request. Someone who came to book goes
     * back to the booking form. Any other remembered page is dropped, as a
     * brand-new customer may not be allowed to open it.
     */
    public function store(RegisterRequest $request, RegisterCustomer $registerCustomer): RedirectResponse
    {
        $user = $registerCustomer->handle(
            name: $request->validated('name'),
            email: $request->validated('email'),
            phone: $request->validated('phone'),
            password: $request->validated('password'),
        );

        Auth::login($user);

        $request->session()->regenerate();

        $wantsToBook = BookingIntent::matches($request->session()->pull('url.intended'));

        return redirect(route($wantsToBook ? 'bookings.create' : 'dashboard', absolute: false))
            ->with('status', 'Welcome to Lekobosi! Your account has been created.');
    }
}
