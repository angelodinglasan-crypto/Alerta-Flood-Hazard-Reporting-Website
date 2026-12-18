<?php

use App\Mail\EmailVerificationCode;
use App\Models\User;

it('renders Filipino after selecting it and keeps that language on later requests', function () {
    $filipinoResponse = $this->get(route('login', ['lang' => 'fil']));

    $filipinoResponse->assertOk()
        ->assertSessionHas('locale', 'fil')
        ->assertSee('<html lang="fil">', false)
        ->assertSee('Mag-sign in sa ALERTA');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="fil">', false)
        ->assertSee('Mag-sign in sa ALERTA');

    $this->get(route('login', ['lang' => 'en']))
        ->assertOk()
        ->assertSessionHas('locale', 'en')
        ->assertSee('<html lang="en">', false)
        ->assertSee('Sign in to ALERTA');
});

it('renders verification emails in the selected language', function () {
    $originalLocale = app()->getLocale();

    try {
        app()->setLocale('fil');
        $mail = new EmailVerificationCode('123456');

        expect($mail->envelope()->subject)
            ->toBe('Ang iyong ALERTA email verification code')
            ->and($mail->render())
            ->toContain('Gamitin ang code na ito upang beripikahin ang iyong email address para sa ALERTA:');
    } finally {
        app()->setLocale($originalLocale);
    }
});

it('renders the English citizen navigation without colliding with the report translation group', function () {
    $originalLocale = app()->getLocale();

    try {
        app()->setLocale('en');

        $this->actingAs(new User(['role_id' => 1]))
            ->view('layouts.app')
            ->assertSee('Report');
    } finally {
        app()->setLocale($originalLocale);
    }
});

it('shows Filipino registration validation messages after switching languages', function () {
    $this->get(route('register', ['lang' => 'fil']))
        ->assertOk()
        ->assertSee('Gumawa ng Citizen Account');

    $this->from(route('register'))
        ->post(route('register.store'), [])
        ->assertRedirect(route('register'));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Kinakailangan ang buong pangalan.')
        ->assertSee('Ilagay ang kumpletong detalye ng iyong bahay/lote');
});
