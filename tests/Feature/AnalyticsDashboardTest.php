<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('barangay')->nullable();
    });

    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('reporter_id')->nullable();
        $table->dateTime('reported_at');
        $table->string('publish_state');
        $table->unsignedInteger('current_status_id');
        $table->unsignedInteger('hazard_type_id')->nullable();
        $table->unsignedInteger('severity_id')->nullable();
        $table->unsignedInteger('danger_level_id')->nullable();
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('hazard_types', function (Blueprint $table): void {
        $table->id();
        $table->string('name_en')->nullable();
        $table->string('name_fil')->nullable();
    });

    Schema::create('severity_levels', function (Blueprint $table): void {
        $table->id();
        $table->string('name_en')->nullable();
        $table->string('name_fil')->nullable();
    });

    Schema::create('report_statuses', function (Blueprint $table): void {
        $table->id();
        $table->string('name_en')->nullable();
        $table->string('name_fil')->nullable();
    });

    Schema::create('responder_teams', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
    });

    Schema::create('dispatches', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('report_id');
        $table->unsignedBigInteger('team_id');
        $table->dateTime('resolved_at')->nullable();
    });
});

afterEach(function () {
    Schema::dropIfExists('dispatches');
    Schema::dropIfExists('responder_teams');
    Schema::dropIfExists('report_statuses');
    Schema::dropIfExists('severity_levels');
    Schema::dropIfExists('hazard_types');
    Schema::dropIfExists('incident_reports');
    Schema::dropIfExists('users');
});

it('shows date-filtered incident totals and responder performance to administrators', function () {
    DB::table('users')->insert([
        ['id' => 11, 'barangay' => 'Bucayao'],
        ['id' => 12, 'barangay' => 'San Vicente'],
    ]);
    DB::table('hazard_types')->insert([
        ['id' => 1, 'name_en' => 'Flooding', 'name_fil' => 'Pagbaha'],
        ['id' => 2, 'name_en' => 'Landslide', 'name_fil' => 'Pagguho ng lupa'],
    ]);
    DB::table('severity_levels')->insert([
        ['id' => 1, 'name_en' => 'Low', 'name_fil' => 'Mababa'],
        ['id' => 2, 'name_en' => 'High', 'name_fil' => 'Mataas'],
        ['id' => 3, 'name_en' => 'Critical', 'name_fil' => 'Kritikal'],
        ['id' => 4, 'name_en' => 'Moderate', 'name_fil' => 'Katamtaman'],
    ]);
    DB::table('report_statuses')->insert([
        ['id' => 1, 'name_en' => 'Reported', 'name_fil' => 'Iniulat'],
        ['id' => 3, 'name_en' => 'Responding', 'name_fil' => 'Tumutugon'],
        ['id' => 4, 'name_en' => 'Resolved', 'name_fil' => 'Nalutas'],
    ]);
    DB::table('responder_teams')->insert([
        ['id' => 1, 'name' => 'North Response Team'],
        ['id' => 2, 'name' => 'South Response Team'],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 101,
            'reporter_id' => 11,
            'reported_at' => '2026-12-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
            'hazard_type_id' => 1,
            'severity_id' => 2,
            'danger_level_id' => 3,
        ],
        [
            'id' => 102,
            'reporter_id' => 11,
            'reported_at' => '2026-12-05 16:00:00',
            'publish_state' => 'pending_review',
            'current_status_id' => 1,
            'hazard_type_id' => 1,
            'severity_id' => 1,
            'danger_level_id' => 1,
        ],
        [
            'id' => 103,
            'reporter_id' => 12,
            'reported_at' => '2026-12-15 09:00:00',
            'publish_state' => 'published',
            'current_status_id' => 3,
            'hazard_type_id' => 2,
            'severity_id' => 3,
            'danger_level_id' => 4,
        ],
    ]);
    DB::table('dispatches')->insert([
        ['id' => 201, 'report_id' => 101, 'team_id' => 1, 'resolved_at' => '2026-12-05 12:00:00'],
        ['id' => 202, 'report_id' => 103, 'team_id' => 2, 'resolved_at' => null],
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $response = $this->actingAs($admin)->get(route('admin.analytics', [
        'date_from' => '2026-06-01',
        'date_to' => '2026-12-05',
    ]));

    $response->assertOk()
        ->assertViewHas('summaryStats', fn (array $stats): bool => $stats === [
            'total' => 2,
            'pending' => 1,
            'approved' => 1,
            'rejected' => 0,
            'ongoing' => 0,
            'resolved' => 1,
        ])
        ->assertViewHas('chartDimensions', fn (array $charts): bool => $charts['hazard']['labels'][0] === 'Flooding'
            && $charts['hazard']['values'][0] === 2
            && $charts['barangay']['labels'][0] === 'Bucayao'
            && in_array('High', $charts['severity']['labels'], true)
            && in_array('Critical', $charts['danger']['labels'], true)
            && in_array('Resolved', $charts['status']['labels'], true)
            && in_array('North Response Team', $charts['team']['labels'], true)
            && count($charts) === 6)
        ->assertViewHas('topTeam', fn (object $team): bool => $team->name === 'North Response Team')
        ->assertViewHas('teamPerformance', fn (Collection $teams): bool => $teams->first()->incidents === 1
            && $teams->first()->resolved === 1)
        ->assertViewHas('monthlyDistribution', fn (Collection $months): bool => $months->count() === 7
            && $months->first()->month === '2026-06'
            && $months->first()->total === 0
            && $months->last()->month === '2026-12'
            && $months->last()->total === 2)
        ->assertSee('id="analytics-month-filter"', false)
        ->assertSee('name="month"', false)
        ->assertSee('Filter monthly charts by month')
        ->assertSee('value="2026-06"', false)
        ->assertSee('value="2026-12"', false)
        ->assertSee('monthFilter.addEventListener(\'change\'', false)
        ->assertSee('this.form.requestSubmit();', false)
        ->assertSee('2026-12')
        ->assertSee('Historical incident distribution');
});

it('renders monthly chart data for the selected month without changing report totals', function () {
    DB::table('severity_levels')->insert([
        ['id' => 1, 'name_en' => 'Low', 'name_fil' => 'Mababa'],
        ['id' => 2, 'name_en' => 'High', 'name_fil' => 'Mataas'],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 501,
            'reported_at' => '2026-11-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
            'severity_id' => 1,
        ],
        [
            'id' => 502,
            'reported_at' => '2026-12-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
            'severity_id' => 2,
        ],
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', ['month' => '2026-11']))
        ->assertOk()
        ->assertViewHas('selectedMonth', '2026-11')
        ->assertViewHas('monthlyChartMonths', fn (Collection $months): bool => $months->count() === 11
            && $months->first() === '2026-01'
            && $months->last() === '2026-11')
        ->assertViewHas('monthlyChartMonthOptions', fn (Collection $months): bool => $months->count() === 12
            && $months->first() === '2026-01'
            && $months->last() === '2026-12')
        ->assertViewHas('monthlyDistribution', fn (Collection $months): bool => $months->count() === 1
            && $months->first()->month === '2026-11'
            && $months->first()->total === 1)
        ->assertViewHas('monthlySeverity', fn (Collection $rows): bool => $rows->count() === 1
            && $rows->first()->label === 'Low'
            && $rows->first()->total === 1)
        ->assertViewHas('sampleMonthlyHistory', fn (array $history): bool => count($history['incidents']) === 11
            && count($history['severity']) === 33
            && count($history['danger']) === 33
            && $history['incidents'][0]['month'] === '2026-01'
            && $history['incidents'][10]['month'] === '2026-11')
        ->assertViewHas('chartDimensions', fn (array $charts): bool => in_array('Sample: Bucayao', $charts['barangay']['labels'], true)
            && in_array('Sample: Low', $charts['severity']['labels'], true)
            && in_array('Sample: Flooding', $charts['hazard']['labels'], true)
            && in_array('Sample: Reported', $charts['status']['labels'], true)
            && in_array('Sample: North Response Team', $charts['team']['labels'], true)
            && array_sum($charts['barangay']['values']) === 9)
        ->assertViewHas('summaryStats', fn (array $stats): bool => $stats['total'] === 2);
});

it('keeps sample trend data visible when a sample-history month is selected', function () {
    DB::table('incident_reports')->insert([
        'id' => 503,
        'reported_at' => '2026-12-05 08:00:00',
        'publish_state' => 'published',
        'current_status_id' => 4,
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', ['month' => '2026-12']))
        ->assertOk()
        ->assertViewHas('showSampleHistory', true)
        ->assertViewHas('monthlyChartMonths', fn (Collection $months): bool => $months->count() === 12
            && $months->first() === '2026-01'
            && $months->last() === '2026-12')
        ->assertViewHas('sampleMonthlyHistory', fn (array $history): bool => count($history['incidents']) === 12
            && count($history['severity']) === 36
            && count($history['danger']) === 36
            && $history['incidents'][11]['month'] === '2026-12')
        ->assertViewHas('summaryStats', fn (array $stats): bool => $stats['total'] === 1);
});

it('renders an explicit zero-data series when the selected month has no reports', function () {
    DB::table('incident_reports')->insert([
        'id' => 504,
        'reported_at' => '2026-11-05 08:00:00',
        'publish_state' => 'published',
        'current_status_id' => 4,
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', [
            'date_from' => '2026-11-01',
            'date_to' => '2026-12-31',
            'month' => '2026-12',
        ]))
        ->assertOk()
        ->assertViewHas('monthlyDistribution', fn (Collection $months): bool => $months->count() === 2
            && $months->first()->month === '2026-11'
            && $months->last()->month === '2026-12'
            && $months->last()->total === 0)
        ->assertViewHas('chartDimensions', fn (array $charts): bool => $charts['barangay']['labels'] === ['No data']
            && $charts['barangay']['values'] === [0])
        ->assertSee("label: 'No data'", false);
});

it('shows clearly labeled sample trend history without adding sample reports to totals', function () {
    DB::table('incident_reports')->insert([
        'id' => 301,
        'reported_at' => '2026-12-05 08:00:00',
        'publish_state' => 'published',
        'current_status_id' => 4,
        'severity_id' => 2,
        'danger_level_id' => 3,
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertViewHas('showSampleHistory', true)
        ->assertViewHas('summaryStats', fn (array $stats): bool => $stats['total'] === 1)
        ->assertViewHas('monthlyChartMonths', fn (Collection $months): bool => $months->count() === 12
            && $months->first() === '2026-01'
            && $months->last() === '2026-12')
        ->assertViewHas('sampleMonthlyHistory', fn (array $history): bool => count($history['incidents']) === 12
            && count($history['severity']) === 36
            && count($history['danger']) === 36)
        ->assertSee('Illustrative sample history is shown to demonstrate chart trends. It is not included in report totals.')
        ->assertSee('Sample history (illustrative)');
});

it('shows actual and sample monthly trends when reports span multiple months', function () {
    DB::table('incident_reports')->insert([
        [
            'id' => 401,
            'reported_at' => '2026-11-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
        ],
        [
            'id' => 402,
            'reported_at' => '2026-12-05 08:00:00',
            'publish_state' => 'published',
            'current_status_id' => 4,
        ],
    ]);

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertViewHas('showSampleHistory', true)
        ->assertViewHas('monthlyChartMonths', fn (Collection $months): bool => $months->count() === 12
            && $months->first() === '2026-01'
            && $months->last() === '2026-12')
        ->assertViewHas('monthlyDistribution', fn (Collection $months): bool => $months->count() === 2
            && $months->first()->month === '2026-11'
            && $months->first()->total === 1
            && $months->last()->month === '2026-12'
            && $months->last()->total === 1)
        ->assertSee('Illustrative sample history is shown to demonstrate chart trends. It is not included in report totals.');
});

it('rejects invalid analytics date formats', function () {
    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', ['date_from' => '12/05/2026']))
        ->assertSessionHasErrors('date_from');
});

it('rejects invalid analytics month formats', function () {
    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', ['month' => '2026-1']))
        ->assertSessionHasErrors('month');
});

it('rejects a selected month outside the current date range', function () {
    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', [
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'month' => '2026-12',
        ]))
        ->assertSessionHasErrors('month');
});

it('rejects analytics date ranges that end before they start', function () {
    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics', [
            'date_from' => '2026-12-15',
            'date_to' => '2026-12-05',
        ]))
        ->assertSessionHasErrors(['date_to' => 'The end date must be on or after the start date.']);
});

it('localizes analytics labels for Filipino administrators', function () {
    app()->setLocale('fil');

    $admin = new User([
        'name' => 'Analytics Admin',
        'email' => 'analytics-admin@example.test',
        'role_id' => 3,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $admin->id = 1;

    $this->actingAs($admin)
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertViewHas('chartDimensions', fn (array $charts): bool => $charts['hazard']['label'] === 'Uri ng Panganib'
            && $charts['severity']['label'] === 'Antas ng Tindi')
        ->assertSee('Pagsusuri ng Nakaraang Datos');
});

it('forbids citizens from viewing administrative analytics', function () {
    $citizen = new User([
        'name' => 'Citizen',
        'email' => 'citizen@example.test',
        'role_id' => 1,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $citizen->id = 2;

    $this->actingAs($citizen)
        ->get(route('admin.analytics'))
        ->assertForbidden();
});
