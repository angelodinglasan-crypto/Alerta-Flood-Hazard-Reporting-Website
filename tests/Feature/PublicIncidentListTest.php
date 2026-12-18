<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for public incident list tests.');
    }

    Schema::dropIfExists('incident_reports');
    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->text('description');
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->string('publish_state');
        $table->timestamp('reported_at')->nullable();
        $table->timestamps();
    });
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('incident_reports');
    }
});

test('public incident list only shows published reports and paginates results', function () {
    for ($reportNumber = 1; $reportNumber <= 26; $reportNumber++) {
        $reportedAt = now()->addSeconds($reportNumber);

        DB::table('incident_reports')->insert([
            'description' => sprintf('PUBLIC REPORT %02d', $reportNumber),
            'latitude' => 13.41,
            'longitude' => 121.18,
            'publish_state' => 'published',
            'reported_at' => $reportedAt,
            'created_at' => $reportedAt,
            'updated_at' => $reportedAt,
        ]);
    }

    $hiddenAt = now()->addMinute();
    DB::table('incident_reports')->insert([
        'description' => 'PRIVATE PENDING REPORT',
        'latitude' => 13.41,
        'longitude' => 121.18,
        'publish_state' => 'pending_review',
        'reported_at' => $hiddenAt,
        'created_at' => $hiddenAt,
        'updated_at' => $hiddenAt,
    ]);

    $this->get(route('incidents.index'))
        ->assertOk()
        ->assertSee('PUBLIC REPORT 26')
        ->assertDontSee('PUBLIC REPORT 01')
        ->assertDontSee('PRIVATE PENDING REPORT')
        ->assertSee('page=2', false)
        ->assertSee('not an official flood-risk assessment or forecast');

    $this->get(route('incidents.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('PUBLIC REPORT 01')
        ->assertDontSee('PRIVATE PENDING REPORT');
});
