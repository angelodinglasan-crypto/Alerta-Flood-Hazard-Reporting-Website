<?php

use App\Models\User;

it('renders navigation links for the authenticated role only', function (int $roleId, string $visibleLink, string $hiddenLink) {
    $this->actingAs(new User(['role_id' => $roleId]))
        ->view('layouts.app')
        ->assertSee($visibleLink)
        ->assertDontSee($hiddenLink)
        ->assertSee('class="top-navbar-main"', false)
        ->assertSee('class="desktop-navigation-row nav-tabs"', false)
        ->assertSee('id="mobile-navigation"', false)
        ->assertSee('data-mobile-menu-open', false);
})->with([
    'citizen' => [1, 'Report a Hazard', 'User Management'],
    'responder' => [2, 'Assigned Incidents', 'Report Management'],
    'admin' => [3, 'Action Center', 'Resident List'],
    'superadmin' => [4, 'Resident List', 'Evacuation Management'],
    'team leader' => [5, 'Operational Map', 'User Management'],
]);

it('provides notifications, language switching, and logout from the mobile menu', function () {
    $this->actingAs(new User(['role_id' => 1]))
        ->view('layouts.app')
        ->assertSee(route('notifications.index'))
        ->assertSee(route('logout'))
        ->assertSee('aria-label="Filipino"', false)
        ->assertSee('aria-label="English"', false);
});

it('links team leader navigation to separate pages', function () {
    $this->actingAs(new User(['role_id' => 5]))
        ->view('layouts.app')
        ->assertSee(route('teamleader.dashboard'))
        ->assertSee(route('teamleader.assigned-incidents'))
        ->assertSee(route('teamleader.operational-map'))
        ->assertDontSee(route('teamleader.dashboard').'#team-assignments')
        ->assertDontSee(route('teamleader.dashboard').'#operational-map');
});
