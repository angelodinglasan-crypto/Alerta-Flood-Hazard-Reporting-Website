<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->nullable();
        $table->string('phone')->nullable();
        $table->string('address')->nullable();
        $table->string('barangay')->nullable();
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('reporter_id')->nullable();
        $table->unsignedBigInteger('hazard_type_id')->nullable();
        $table->unsignedBigInteger('danger_level_id')->nullable();
        $table->unsignedBigInteger('submitted_severity_id')->nullable();
        $table->dateTime('reported_at');
        $table->string('publish_state');
        $table->unsignedBigInteger('current_status_id');
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('report_photos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('report_id');
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('hazard_types', function (Blueprint $table): void {
        $table->id();
        $table->string('name_en')->nullable();
    });

    Schema::create('severity_levels', function (Blueprint $table): void {
        $table->id();
        $table->string('name_en')->nullable();
    });

    Schema::create('responder_teams', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
    });

    Schema::create('dispatches', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('report_id');
        $table->unsignedBigInteger('team_id');
        $table->dateTime('assigned_at')->nullable();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('dispatches');
    Schema::dropIfExists('responder_teams');
    Schema::dropIfExists('severity_levels');
    Schema::dropIfExists('hazard_types');
    Schema::dropIfExists('report_photos');
    Schema::dropIfExists('incident_reports');
    Schema::dropIfExists('users');
});

it('exports filtered reports with severity and danger levels in the PDF', function () {
    DB::table('hazard_types')->insert([
        ['id' => 1, 'name_en' => 'Flooding'],
        ['id' => 2, 'name_en' => 'Landslide'],
    ]);
    DB::table('severity_levels')->insert([
        ['id' => 1, 'name_en' => 'Low'],
        ['id' => 2, 'name_en' => 'High'],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 51,
            'hazard_type_id' => 1,
            'submitted_severity_id' => 1,
            'danger_level_id' => 2,
            'reported_at' => '2026-12-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
        ],
        [
            'id' => 52,
            'hazard_type_id' => 2,
            'submitted_severity_id' => 2,
            'danger_level_id' => 2,
            'reported_at' => '2026-12-15 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 3,
        ],
    ]);

    $admin = new User([
        'name' => 'PDF Admin',
        'email' => 'pdf-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 3;

    $response = $this->actingAs($admin)->get(route('review.export.pdf', [
        'date_from' => '2026-12-05',
        'date_to' => '2026-12-05',
        'status' => 'all',
    ]));

    $response->assertOk()
        ->assertDownload()
        ->assertStreamed();

    $contents = $response->streamedContent();

    expect($contents)
        ->toStartWith('%PDF-1.4')
        ->toContain('AL-0051')
        ->toContain('Severity: Low')
        ->toContain('Danger: High')
        ->not->toContain('AL-0052');
});
