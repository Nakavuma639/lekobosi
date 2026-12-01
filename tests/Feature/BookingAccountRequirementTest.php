<?php

use App\Models\Booking;
use App\Models\User;

it('sends guests who open the booking form to registration', function () {
    $this->get(route('bookings.create'))->assertRedirect(route('register'));
});

it('sends guests who post a booking to registration and stores nothing', function () {
    $this->post(route('bookings.store'), ['fullname' => 'Amina Nakato'])
        ->assertRedirect(route('register'));

    expect(Booking::query()->count())->toBe(0);
});

it('explains on both account pages why an account is needed, with a login link for existing customers', function () {
    $this->get(route('bookings.create'));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('You need an account to book an event.')
        ->assertSee(route('login'));
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Log in to book an event.');
});

it('does not mention booking to visitors who open the account pages directly', function () {
    $this->get(route('register'))->assertOk()->assertDontSee('You need an account to book an event.');
    $this->get(route('login'))->assertOk()->assertDontSee('Log in to book an event.');
});

it('returns new customers to a prefilled booking form after they register', function () {
    $this->get(route('bookings.create'));

    $response = $this->post(route('register'), [
        'name' => 'Amina Nakato',
        'email' => 'amina@example.com',
        'phone' => '0772 123 456',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('bookings.create'));
    $this->followRedirects($response)
        ->assertOk()
        ->assertSee('Your account has been created.')
        ->assertSee('value="amina@example.com"', escape: false);
});

it('still returns new customers to the booking form after a registration mistake', function () {
    $this->get(route('bookings.create'));
    $this->post(route('register'), [])->assertSessionHasErrors('email');

    $this->post(route('register'), [
        'name' => 'Amina Nakato',
        'email' => 'amina@example.com',
        'phone' => '0772 123 456',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('bookings.create'));
});

it('sends new customers to their dashboard when the page they first tried was not the booking form', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $this->post(route('register'), [
        'name' => 'Amina Nakato',
        'email' => 'amina@example.com',
        'phone' => '0772 123 456',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionMissing('url.intended');
});

it('recognises the booking form when a proxy changes the scheme or a link adds a query string', function (string $intendedUrl) {
    $this->withSession(['url.intended' => $intendedUrl])
        ->get(route('register'))
        ->assertOk()
        ->assertSee('You need an account to book an event.');
})->with([
    'https' => ['https://localhost/booking'],
    'query string' => ['http://localhost/booking?utm_source=facebook'],
]);

it('returns existing customers to the booking form after they log in', function () {
    $customer = User::factory()->create();
    $this->get(route('bookings.create'));

    $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])
        ->assertRedirect(route('bookings.create'));
});

it('sends the back office to the staff booking form', function (string $role) {
    $response = $this->actingAs(User::factory()->{$role}()->create())->get(route('bookings.create'));

    $response->assertRedirect(route('admin.bookings.create'));
    $this->followRedirects($response)->assertOk();
})->with(['staff', 'admin']);
