<?php

use App\Models\User;

test('field report rejects an observer submission without written conditions', function () {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for field report validation tests.');
    }

    $responder = new User([
        'name' => 'Phase Four Responder',
        'email' => 'phase-four-responder@alerta.com',
        'role_id' => 2,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $responder->id = 902;

    $this->actingAs($responder)
        ->post('/dashboard/responder/dispatches/77/field-report', [
            'actual_conditions' => '',
            'confirmed_hazard_type_id' => 1,
            'verified_severity_id' => 2,
            'affected_individuals' => 3,
            'operation_status' => 'ongoing',
        ])
        ->assertSessionHasErrors(['actual_conditions']);
});

test('non-superadmin users cannot access team management', function () {
    $admin = new User([
        'name' => 'Phase Four Admin',
        'email' => 'phase-four-admin@alerta.com',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 903;

    $this->actingAs($admin)
        ->get(route('superadmin.teams'))
        ->assertForbidden();
});
