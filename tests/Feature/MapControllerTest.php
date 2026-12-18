<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for live map tests.');
    }

    Schema::dropIfExists('incident_reports');
    Schema::dropIfExists('severity_levels');
    Schema::dropIfExists('operational_pins');
    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->text('description')->nullable();
        $table->unsignedBigInteger('severity_id')->nullable();
        $table->string('publish_state');
        $table->unsignedBigInteger('current_status_id')->nullable();
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->dateTime('deleted_at')->nullable();
    });
    Schema::create('severity_levels', function (Blueprint $table): void {
        $table->unsignedBigInteger('id')->primary();
        $table->string('name_en');
        $table->string('map_color');
    });
    Schema::create('operational_pins', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('incident_report_id')->nullable();
        $table->string('title');
        $table->text('description')->nullable();
        $table->string('pin_type');
        $table->decimal('latitude', 10, 7);
        $table->decimal('longitude', 10, 7);
        $table->string('status');
        $table->dateTime('deleted_at')->nullable();
    });
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('incident_reports');
        Schema::dropIfExists('severity_levels');
        Schema::dropIfExists('operational_pins');
    }
});

test('live hazard map is displayed without KPI cards', function () {
    $this->get(route('map'))
        ->assertOk()
        ->assertSee('id="map"', false)
        ->assertSee('community-submitted reports reviewed before publication')
        ->assertDontSee('Total Reports')
        ->assertDontSee('Pending Review')
        ->assertDontSee('Resolved')
        ->assertDontSee('Active Teams');
});

test('public map shows severity-colored active hazard pins linked to published active incidents only', function () {
    DB::table('severity_levels')->insert([
        'id' => 3,
        'name_en' => 'High',
        'map_color' => '#EF4444',
    ]);

    DB::table('incident_reports')->insert([
        ['id' => 1, 'description' => 'Published hazard', 'severity_id' => 3, 'publish_state' => 'published', 'current_status_id' => 2, 'latitude' => 13.41, 'longitude' => 121.18],
        ['id' => 2, 'description' => 'Pending hazard', 'severity_id' => 3, 'publish_state' => 'pending_review', 'current_status_id' => 2, 'latitude' => 13.42, 'longitude' => 121.19],
        ['id' => 3, 'description' => 'Resolved hazard', 'severity_id' => 3, 'publish_state' => 'published', 'current_status_id' => 4, 'latitude' => 13.43, 'longitude' => 121.20],
    ]);

    DB::table('operational_pins')->insert([
        ['id' => 1, 'incident_report_id' => 1, 'title' => 'Internal pin note', 'description' => 'Internal description', 'pin_type' => 'hazard', 'latitude' => 13.411, 'longitude' => 121.181, 'status' => 'active'],
        ['id' => 2, 'incident_report_id' => 2, 'title' => 'Pending pin', 'description' => null, 'pin_type' => 'hazard', 'latitude' => 13.421, 'longitude' => 121.191, 'status' => 'active'],
        ['id' => 3, 'incident_report_id' => 3, 'title' => 'Resolved pin', 'description' => null, 'pin_type' => 'hazard', 'latitude' => 13.431, 'longitude' => 121.201, 'status' => 'active'],
        ['id' => 4, 'incident_report_id' => 1, 'title' => 'Checkpoint', 'description' => null, 'pin_type' => 'checkpoint', 'latitude' => 13.441, 'longitude' => 121.211, 'status' => 'active'],
        ['id' => 5, 'incident_report_id' => 1, 'title' => 'Resolved pin status', 'description' => null, 'pin_type' => 'hazard', 'latitude' => 13.451, 'longitude' => 121.221, 'status' => 'resolved'],
    ]);

    $this->get(route('map'))
        ->assertOk()
        ->assertViewHas('pinnedHazards', fn ($pins): bool => $pins->count() === 1
            && $pins->first()->id === 1
            && $pins->first()->severity_name === 'High'
            && $pins->first()->severity_color === '#EF4444')
        ->assertSee('Pinned hazard')
        ->assertDontSee('Internal pin note')
        ->assertSee("fillColor: pin.severity_color || '#64748B'", false);
});

test('public map renders report descriptions as text instead of HTML', function () {
    DB::table('incident_reports')->insert([
        'description' => '<img src=x onerror=alert(1)>',
        'severity_id' => 3,
        'publish_state' => 'published',
        'current_status_id' => 1,
        'latitude' => 13.41,
        'longitude' => 121.18,
    ]);

    $this->get(route('map'))
        ->assertOk()
        ->assertSee('description.textContent = incident.description || "No description provided.";', false)
        ->assertSee('bindPopup(popupContent)', false)
        ->assertDontSee('const popupContent = "<div><strong>" + incident.description', false);
});
