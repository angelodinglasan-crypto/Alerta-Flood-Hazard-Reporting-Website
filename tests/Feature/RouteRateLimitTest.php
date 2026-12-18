<?php

use Illuminate\Support\Facades\RateLimiter;

test('login submissions are limited per email and client', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login'), [
            'email' => 'invalid',
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    $this->post(route('login'), [
        'email' => 'invalid',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

test('registration requests are restricted for five minutes after the limit is exceeded', function () {
    RateLimiter::clear('registration-attempts:127.0.0.1');
    RateLimiter::clear('registration-restriction:127.0.0.1');

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->from(route('register'))
            ->post(route('register'))
            ->assertRedirect(route('register'));
    }

    $this->from(route('register'))
        ->post(route('register'))
        ->assertRedirect(route('register.restricted'));
    $this->get(route('register.restricted'))
        ->assertOk()
        ->assertSee('Registration temporarily restricted')
        ->assertSee('5:00');
    $this->from(route('register'))
        ->post(route('register'))
        ->assertRedirect(route('register.restricted'));

    $this->travel(5)->minutes();

    $this->get(route('register.restricted'))
        ->assertRedirect(route('register'));
});

test('incident report submissions are rate limited', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('report.store'))->assertRedirect();
    }

    $this->post(route('report.store'))->assertTooManyRequests();
});
