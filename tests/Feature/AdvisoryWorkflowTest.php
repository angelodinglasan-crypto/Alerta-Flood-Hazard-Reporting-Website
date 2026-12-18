<?php

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function createAdvisoryWorkflowSchema(): void
{
    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->unsignedTinyInteger('role_id');
        $table->string('name', 150);
        $table->string('email')->unique();
        $table->string('phone', 20)->nullable();
        $table->string('password_hash');
        $table->string('status');
        $table->string('barangay', 150)->nullable();
        $table->string('sitio', 100)->nullable();
        $table->unsignedSmallInteger('purok_id')->nullable();
        $table->boolean('email_opt_in')->default(false);
        $table->string('preferred_language')->default('en');
        $table->dateTime('deleted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('reporter_id')->nullable();
        $table->text('description');
        $table->string('landmark')->nullable();
        $table->decimal('latitude', 10, 7)->default(13.411);
        $table->decimal('longitude', 10, 7)->default(121.18);
        $table->unsignedTinyInteger('current_status_id');
        $table->string('publish_state');
        $table->unsignedSmallInteger('hazard_type_id')->nullable();
        $table->unsignedTinyInteger('severity_id')->nullable();
        $table->unsignedTinyInteger('submitted_severity_id')->nullable();
        $table->unsignedTinyInteger('recommended_danger_level_id')->nullable();
        $table->unsignedTinyInteger('danger_level_id')->nullable();
        $table->json('survey_responses')->nullable();
        $table->text('decision_reason')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->unsignedBigInteger('reviewed_by')->nullable();
        $table->dateTime('reviewed_at')->nullable();
        $table->unsignedInteger('affected_individuals')->nullable();
        $table->boolean('medical_assistance_required')->default(false);
        $table->boolean('evacuation_required')->default(false);
        $table->unsignedSmallInteger('purok_id')->nullable();
        $table->dateTime('reported_at')->nullable();
        $table->timestamps();
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('advisories', function (Blueprint $table): void {
        $table->id();
        $table->string('type');
        $table->unsignedBigInteger('incident_report_id')->nullable();
        $table->unsignedTinyInteger('audience_role_id')->nullable();
        $table->string('title_en', 200);
        $table->text('body_en');
        $table->string('title_fil', 200);
        $table->text('body_fil');
        $table->string('status');
        $table->string('audience_type', 20)->nullable();
        $table->string('audience_barangay', 150)->nullable();
        $table->string('audience_sitio', 100)->nullable();
        $table->string('original_language', 3)->nullable();
        $table->string('original_title', 200)->nullable();
        $table->text('original_message')->nullable();
        $table->string('translation_status', 20)->nullable();
        $table->string('translation_error', 500)->nullable();
        $table->dateTime('translation_reviewed_at')->nullable();
        $table->dateTime('archived_at')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('approved_by')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('sent_at')->nullable();
        $table->timestamps();
    });

    Schema::create('responder_teams', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('name', 120)->unique();
        $table->string('contact_number', 20)->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('advisory_target_teams', function (Blueprint $table): void {
        $table->unsignedBigInteger('advisory_id');
        $table->unsignedInteger('team_id');
        $table->timestamps();
        $table->primary(['advisory_id', 'team_id']);
        $table->index('team_id');
    });

    Schema::create('responder_team_members', function (Blueprint $table): void {
        $table->increments('id');
        $table->unsignedInteger('team_id');
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('full_name', 150);
        $table->string('position_title', 80)->nullable();
        $table->string('contact_number', 20)->nullable();
        $table->boolean('is_team_leader')->default(false);
        $table->timestamps();
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('dispatches', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('report_id');
        $table->unsignedInteger('team_id');
        $table->unsignedBigInteger('assigned_by')->nullable();
        $table->dateTime('assigned_at');
        $table->dateTime('dispatched_at')->nullable();
        $table->dateTime('arrived_at')->nullable();
        $table->dateTime('resolved_at')->nullable();
        $table->string('notes', 1000)->nullable();
        $table->timestamps();
    });

    Schema::create('responder_field_reports', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('dispatch_id');
        $table->unsignedBigInteger('incident_report_id');
        $table->unsignedBigInteger('responder_id')->nullable();
        $table->unsignedInteger('team_id');
        $table->text('actual_conditions');
        $table->unsignedSmallInteger('confirmed_hazard_type_id')->nullable();
        $table->unsignedTinyInteger('verified_severity_id')->nullable();
        $table->unsignedInteger('affected_individuals')->default(0);
        $table->boolean('evacuation_required')->default(false);
        $table->boolean('medical_assistance_required')->default(false);
        $table->text('other_observations')->nullable();
        $table->string('operation_status')->default('ongoing');
        $table->timestamps();
    });

    Schema::create('responder_field_report_photos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('field_report_id');
        $table->unsignedBigInteger('uploaded_by')->nullable();
        $table->string('file_path', 500);
        $table->string('mime_type', 100);
        $table->unsignedInteger('file_size_bytes');
        $table->timestamps();
    });

    Schema::create('operational_pins', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('team_id')->nullable();
        $table->unsignedBigInteger('incident_report_id')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->string('title', 150);
        $table->text('description')->nullable();
        $table->string('pin_type')->default('other');
        $table->decimal('latitude', 10, 7);
        $table->decimal('longitude', 10, 7);
        $table->string('status')->default('active');
        $table->dateTime('deleted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('dispatch_evidence', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('dispatch_id')->unique();
        $table->unsignedBigInteger('uploaded_by')->nullable();
        $table->string('file_path', 500);
        $table->string('mime_type', 100);
        $table->unsignedInteger('file_size_bytes');
        $table->timestamps();
    });

    Schema::create('evacuation_sites', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('address')->nullable();
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->string('status');
        $table->dateTime('deleted_at')->nullable();
    });

    Schema::create('hazard_types', function (Blueprint $table): void {
        $table->unsignedSmallInteger('id')->primary();
        $table->string('name_en');
        $table->boolean('is_active')->default(true);
    });

    Schema::create('severity_levels', function (Blueprint $table): void {
        $table->unsignedTinyInteger('id')->primary();
        $table->string('name_en');
        $table->string('map_color')->nullable();
        $table->unsignedTinyInteger('severity_rank')->default(1);
    });

    Schema::create('puroks', function (Blueprint $table): void {
        $table->unsignedSmallInteger('id')->primary();
        $table->string('name');
        $table->boolean('is_active')->default(true);
    });

    Schema::create('advisory_target_areas', function (Blueprint $table): void {
        $table->unsignedBigInteger('advisory_id');
        $table->unsignedSmallInteger('purok_id');
        $table->timestamps();
        $table->primary(['advisory_id', 'purok_id']);
    });

    Schema::create('notifications', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->string('notifiable_type');
        $table->unsignedBigInteger('notifiable_id');
        $table->text('data');
        $table->dateTime('read_at')->nullable();
        $table->timestamps();
        $table->index(['notifiable_type', 'notifiable_id']);
    });

    Schema::create('audit_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('actor_id')->nullable();
        $table->string('action');
        $table->string('entity_type');
        $table->unsignedBigInteger('entity_id');
        $table->text('old_values');
        $table->text('new_values');
        $table->string('ip_address', 45)->nullable();
        $table->string('user_agent', 500)->nullable();
        $table->dateTime('created_at')->nullable();
    });
}

function dropAdvisoryWorkflowSchema(): void
{
    foreach ([
        'puroks',
        'severity_levels',
        'hazard_types',
        'evacuation_sites',
        'notifications',
        'audit_logs',
        'advisory_target_areas',
        'dispatch_evidence',
        'responder_field_report_photos',
        'responder_field_reports',
        'operational_pins',
        'dispatches',
        'responder_team_members',
        'responder_teams',
        'advisory_target_teams',
        'users',
        'advisories',
        'incident_reports',
    ] as $table) {
        Schema::dropIfExists($table);
    }
}

function workflowUser(int $id, int $roleId): User
{
    $user = new User([
        'name' => 'Workflow User',
        'email' => "workflow{$id}@example.test",
        'role_id' => $roleId,
        'preferred_language' => 'en',
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $user->id = $id;

    return $user;
}

/**
 * @return array{teamId: int, incidentId: int, dispatchId: int, fieldReportId: int}
 */
function seedResponderLogFixture(int $responderId = 22): array
{
    $now = now();

    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => $responderId,
        'full_name' => "Responder {$responderId}",
        'is_team_leader' => false,
    ]);
    DB::table('hazard_types')->insert([
        'id' => 1,
        'name_en' => 'Flooding',
        'is_active' => true,
    ]);
    DB::table('severity_levels')->insert([
        'id' => 1,
        'name_en' => 'High',
        'map_color' => '#DC2626',
        'severity_rank' => 3,
    ]);
    DB::table('incident_reports')->insert([
        'id' => 601,
        'description' => 'Flooding observed near the public market.',
        'landmark' => 'Public Market',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'current_status_id' => 3,
        'publish_state' => 'published',
        'hazard_type_id' => 1,
        'severity_id' => 1,
        'affected_individuals' => 3,
        'medical_assistance_required' => true,
        'evacuation_required' => true,
        'reported_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('dispatches')->insert([
        'id' => 701,
        'report_id' => 601,
        'team_id' => 12,
        'assigned_at' => $now,
        'dispatched_at' => $now,
        'arrived_at' => $now,
        'notes' => 'Check the market entrance.',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('responder_field_reports')->insert([
        'id' => 801,
        'dispatch_id' => 701,
        'incident_report_id' => 601,
        'responder_id' => $responderId,
        'team_id' => 12,
        'actual_conditions' => 'Water is rising around the market entrance.',
        'confirmed_hazard_type_id' => 1,
        'verified_severity_id' => 1,
        'affected_individuals' => 4,
        'evacuation_required' => true,
        'medical_assistance_required' => true,
        'other_observations' => 'Keep the east access road clear.',
        'operation_status' => 'ongoing',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('responder_field_report_photos')->insert([
        'id' => 901,
        'field_report_id' => 801,
        'uploaded_by' => $responderId,
        'file_path' => 'responder-field-evidence/market.jpg',
        'mime_type' => 'image/jpeg',
        'file_size_bytes' => 1200,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return [
        'teamId' => 12,
        'incidentId' => 601,
        'dispatchId' => 701,
        'fieldReportId' => 801,
    ];
}

function insertWorkflowAccount(int $id, int $roleId, string $name, ?string $email = null): void
{
    DB::table('users')->insert([
        'id' => $id,
        'role_id' => $roleId,
        'name' => $name,
        'email' => $email ?? "workflow-account{$id}@example.test",
        'password_hash' => 'not-used-in-this-test',
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function seedApprovalSeverityLevels(): void
{
    DB::table('severity_levels')->insert([
        ['id' => 1, 'name_en' => 'Low', 'severity_rank' => 1],
        ['id' => 2, 'name_en' => 'Moderate', 'severity_rank' => 2],
        ['id' => 3, 'name_en' => 'High', 'severity_rank' => 3],
        ['id' => 4, 'name_en' => 'Critical', 'severity_rank' => 4],
    ]);
}

function seedPendingApprovalIncident(int $reportId, int $recommendedDangerLevelId): void
{
    DB::table('incident_reports')->insert([
        'id' => $reportId,
        'description' => 'Rising flood water near the school.',
        'current_status_id' => 1,
        'publish_state' => 'pending_review',
        'severity_id' => $recommendedDangerLevelId,
        'submitted_severity_id' => $recommendedDangerLevelId,
        'recommended_danger_level_id' => $recommendedDangerLevelId,
        'danger_level_id' => $recommendedDangerLevelId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function seedAutoAssignableResponseTeam(int $teamId = 12, int $leaderId = 55, int $responderId = 22): void
{
    DB::table('responder_teams')->insert([
        'id' => $teamId,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    insertWorkflowAccount($leaderId, 5, "Team Leader {$leaderId}");
    insertWorkflowAccount($responderId, 2, "Responder {$responderId}");
    DB::table('responder_team_members')->insert([
        [
            'team_id' => $teamId,
            'user_id' => $leaderId,
            'full_name' => "Team Leader {$leaderId}",
            'is_team_leader' => true,
        ],
        [
            'team_id' => $teamId,
            'user_id' => $responderId,
            'full_name' => "Responder {$responderId}",
            'is_team_leader' => false,
        ],
    ]);
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for advisory workflow database tests.');
    }

    createAdvisoryWorkflowSchema();
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        dropAdvisoryWorkflowSchema();
    }
});

test('admin can draft, edit, publish, and archive audience-targeted advisories', function () {
    $admin = workflowUser(3, 3);

    insertWorkflowAccount(100, 1, 'Bucayao Resident');
    insertWorkflowAccount(101, 1, 'Other Barangay Resident');
    DB::table('users')->where('id', 100)->update(['barangay' => 'Bucayao']);
    DB::table('users')->where('id', 101)->update(['barangay' => 'Lalud']);
    $targetResident = User::query()->findOrFail(100);
    $otherResident = User::query()->findOrFail(101);
    Notification::fake();

    $this->actingAs($admin)
        ->get(route('admin.advisories'))
        ->assertOk()
        ->assertSee('Advisory Management')
        ->assertSee('Create advisory')
        ->assertSee('Specific Barangay')
        ->assertDontSee('Assign response teams');

    $this->actingAs($admin)
        ->get(route('admin.action-center'))
        ->assertOk()
        ->assertSee('Assign response teams')
        ->assertDontSee('Create advisory');

    $response = $this->actingAs($admin)
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'draft',
            'type' => 'evacuation_order',
            'audience_type' => 'barangay',
            'audience_barangay' => 'Bucayao',
            'title_en' => 'Move to the evacuation center',
            'body_en' => 'Use the north entrance.',
        ]);

    $response->assertRedirect(route('admin.advisories'));
    $response->assertSessionHas('success', 'Advisory draft saved.');
    $this->assertDatabaseHas('advisories', [
        'type' => 'evacuation_order',
        'audience_type' => 'barangay',
        'audience_barangay' => 'Bucayao',
        'title_en' => 'Move to the evacuation center',
        'title_fil' => '',
        'status' => 'draft',
        'created_by' => 3,
    ]);

    $advisoryId = (int) DB::table('advisories')->value('id');
    $this->put(route('admin.advisories.update', $advisoryId), [
        'type' => 'evacuation_order',
        'audience_type' => 'barangay',
        'audience_barangay' => 'Bucayao',
        'title_en' => 'Move to the nearest evacuation center',
        'body_en' => 'Use the north entrance.',
        'title_fil' => 'Pumunta sa evacuation center',
        'body_fil' => 'Gamitin ang hilagang pasukan.',
    ])->assertRedirect(route('admin.advisories'));

    $this->post(route('admin.advisories.publish', $advisoryId))
        ->assertRedirect(route('admin.advisories'))
        ->assertSessionHas('success', 'Advisory published successfully.');

    $this->assertDatabaseHas('advisories', [
        'id' => $advisoryId,
        'status' => 'sent',
        'title_en' => 'Move to the nearest evacuation center',
    ]);
    Notification::assertSentTo($targetResident, SystemActivityNotification::class);
    Notification::assertNotSentTo($otherResident, SystemActivityNotification::class);

    $this->post(route('admin.advisories.archive', $advisoryId))
        ->assertRedirect(route('admin.advisories'));
    $this->assertDatabaseHas('advisories', ['id' => $advisoryId]);
    $this->assertNotNull(DB::table('advisories')->where('id', $advisoryId)->value('archived_at'));
    $this->actingAs($admin)
        ->get(route('admin.advisories'))
        ->assertOk()
        ->assertSee('Archived advisories')
        ->assertSee('Move to the nearest evacuation center');
});

test('purok audience targeting is no longer accepted', function () {
    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'publish',
            'type' => 'advisory',
            'audience_type' => 'purok',
            'audience_purok_id' => 4,
            'source_language' => 'en',
            'title_original' => 'Purok flood warning',
            'body_original' => 'Move away from the creek.',
            'title_en' => 'Purok flood warning',
            'body_en' => 'Move away from the creek.',
            'title_fil' => 'Babala sa baha',
            'body_fil' => 'Lumayo sa sapa.',
        ]);

    $response->assertRedirect(route('admin.advisories'))
        ->assertSessionHasErrors('audience_type');
    $this->assertDatabaseCount('advisories', 0);
});

test('sitio advisories are limited to residents of the selected sitio', function () {
    insertWorkflowAccount(112, 1, 'Sitio One Resident');
    insertWorkflowAccount(113, 1, 'Sitio Two Resident');
    DB::table('users')->where('id', 112)->update(['barangay' => 'Bucayao', 'sitio' => 'Sitio 1']);
    DB::table('users')->where('id', 113)->update(['barangay' => 'Bucayao', 'sitio' => 'Sitio 2']);
    $targetResident = User::query()->findOrFail(112);
    $otherResident = User::query()->findOrFail(113);
    Notification::fake();

    $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'publish',
            'type' => 'advisory',
            'audience_type' => 'sitio',
            'audience_barangay' => 'Bucayao',
            'audience_sitio' => 'Sitio 1',
            'title_en' => 'Sitio One warning',
            'body_en' => 'Stay clear of the flooded road.',
            'title_fil' => 'Babala sa Sitio 1',
            'body_fil' => 'Lumayo sa binahang kalsada.',
        ])
        ->assertRedirect(route('admin.advisories'));

    Notification::assertSentTo($targetResident, SystemActivityNotification::class);
    Notification::assertNotSentTo($otherResident, SystemActivityNotification::class);
    $this->actingAs($otherResident)
        ->get(route('advisories.index'))
        ->assertOk()
        ->assertDontSee('Sitio One warning');
});

test('citizens can save their advisory location and email notification preference', function () {
    insertWorkflowAccount(114, 1, 'Notification Preferences Resident');
    DB::table('puroks')->insert(['id' => 6, 'name' => 'Purok 6', 'is_active' => true]);
    $citizen = User::query()->findOrFail(114);

    $this->actingAs($citizen)
        ->put(route('notifications.preferences.update'), [
            'email_opt_in' => '1',
            'barangay' => 'Bucayao',
            'sitio' => 'Sitio 1',
            'purok_id' => 6,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('users', [
        'id' => 114,
        'email_opt_in' => 1,
        'barangay' => 'Bucayao',
        'sitio' => 'Sitio 1',
        'purok_id' => 6,
    ]);

    $this->actingAs($citizen)
        ->put(route('notifications.preferences.update'), [
            'barangay' => 'Bucayao',
        ])
        ->assertRedirect();
    $this->assertDatabaseHas('users', [
        'id' => 114,
        'email_opt_in' => 0,
    ]);
});

test('admin can assign an unassigned published report to an active team', function () {
    $admin = workflowUser(3, 3);
    DB::table('incident_reports')->insert([
        'id' => 81,
        'description' => 'Fallen power line',
        'landmark' => 'Near the health center',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    $this->actingAs($admin)
        ->get(route('admin.action-center'))
        ->assertOk()
        ->assertSee('<option value="12">North Response Team</option>', false);

    $response = $this->actingAs($admin)
        ->from(route('admin.action-center'))
        ->post(route('admin.dispatches.assign'), [
            'report_id' => 81,
            'team_id' => 12,
            'notes' => 'Respond to the fallen line.',
        ]);

    $response->assertRedirect(route('admin.action-center'));
    $this->assertDatabaseHas('dispatches', [
        'report_id' => 81,
        'team_id' => 12,
        'assigned_by' => 3,
        'notes' => 'Respond to the fallen line.',
    ]);

    $duplicateResponse = $this->from(route('admin.action-center'))
        ->post(route('admin.dispatches.assign'), [
            'report_id' => 81,
            'team_id' => 12,
        ]);

    $duplicateResponse->assertSessionHasErrors('report_id');
    $this->assertDatabaseCount('dispatches', 1);
});

test('automatically assigns High and Critical approvals to a staffed available team', function (int $dangerLevelId): void {
    seedApprovalSeverityLevels();
    seedPendingApprovalIncident(81, 1);
    seedAutoAssignableResponseTeam();
    Notification::fake();

    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('review.show', 81))
        ->post(route('review.approve', 81), [
            'danger_level_id' => $dangerLevelId,
            'decision_reason' => 'Verified by the Admin.',
        ]);

    $response->assertRedirect(route('review.show', 81))
        ->assertSessionHas('success', 'Report approved and automatically assigned to North Response Team, led by Team Leader 55.');
    $this->assertDatabaseHas('incident_reports', [
        'id' => 81,
        'publish_state' => 'published',
        'danger_level_id' => $dangerLevelId,
    ]);
    $this->assertDatabaseHas('dispatches', [
        'report_id' => 81,
        'team_id' => 12,
        'assigned_by' => 3,
    ]);

    $teamLeader = User::query()->findOrFail(55);
    $responder = User::query()->findOrFail(22);
    Notification::assertSentTo(
        [$teamLeader],
        SystemActivityNotification::class,
        fn (SystemActivityNotification $notification): bool => $notification->event === 'incident_assigned'
            && $notification->url === route('teamleader.dashboard'),
    );
    Notification::assertSentTo(
        [$responder],
        SystemActivityNotification::class,
        fn (SystemActivityNotification $notification): bool => $notification->event === 'incident_assigned'
            && $notification->url === route('responder.dashboard'),
    );
})->with([
    'High' => 3,
    'Critical' => 4,
]);

test('does not auto-assign when the Admin approves below High despite a higher recommendation', function (): void {
    seedApprovalSeverityLevels();
    seedPendingApprovalIncident(81, 4);
    seedAutoAssignableResponseTeam();
    Notification::fake();

    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('review.show', 81))
        ->post(route('review.approve', 81), [
            'danger_level_id' => 2,
            'decision_reason' => 'Field evidence supports a lower danger level.',
        ]);

    $response->assertRedirect(route('review.show', 81))
        ->assertSessionHas('success', 'Report approved and published.');
    $this->assertDatabaseHas('incident_reports', [
        'id' => 81,
        'publish_state' => 'published',
        'danger_level_id' => 2,
    ]);
    $this->assertDatabaseCount('dispatches', 0);
    Notification::assertNothingSent();
});

test('approves a High report but warns when no active team leader and responder are available', function (): void {
    seedApprovalSeverityLevels();
    seedPendingApprovalIncident(81, 3);
    seedAutoAssignableResponseTeam();
    DB::table('users')->where('id', 22)->update(['status' => 'inactive']);
    Notification::fake();

    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('review.show', 81))
        ->post(route('review.approve', 81), [
            'danger_level_id' => 3,
            'decision_reason' => 'Verified as high danger.',
        ]);

    $response->assertRedirect(route('review.show', 81))
        ->assertSessionHas('error', 'Report approved and published, but no staffed available response team with an active leader was found. Assign it manually from the Action Center.');
    $this->assertDatabaseHas('incident_reports', [
        'id' => 81,
        'publish_state' => 'published',
        'danger_level_id' => 3,
    ]);
    $this->assertDatabaseCount('dispatches', 0);
    Notification::assertNothingSent();
});

test('does not auto-assign a High report to a team already in action', function (): void {
    seedApprovalSeverityLevels();
    seedPendingApprovalIncident(81, 3);
    seedAutoAssignableResponseTeam();
    DB::table('incident_reports')->insert([
        'id' => 80,
        'description' => 'Earlier response',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'report_id' => 80,
        'team_id' => 12,
        'assigned_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    Notification::fake();

    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('review.show', 81))
        ->post(route('review.approve', 81), [
            'danger_level_id' => 3,
            'decision_reason' => 'Verified as high danger.',
        ]);

    $response->assertRedirect(route('review.show', 81))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('incident_reports', [
        'id' => 81,
        'publish_state' => 'published',
    ]);
    $this->assertDatabaseCount('dispatches', 1);
    Notification::assertNothingSent();
});

test('admins can dispatch a published report manually to an available team', function (): void {
    seedAutoAssignableResponseTeam();
    DB::table('incident_reports')->insert([
        'id' => 81,
        'description' => 'Flooding needs manual team coordination.',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    Notification::fake();

    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('review.index'))
        ->post(route('admin.dispatches.assign'), [
            'report_id' => 81,
            'team_id' => 12,
            'notes' => 'Manual assignment after availability check.',
        ]);

    $response->assertRedirect(route('review.index'))
        ->assertSessionHas('success', 'Team successfully dispatched to the incident!');
    $this->assertDatabaseHas('dispatches', [
        'report_id' => 81,
        'team_id' => 12,
        'assigned_by' => 3,
        'notes' => 'Manual assignment after availability check.',
    ]);
    Notification::assertSentTo(
        [User::query()->findOrFail(55), User::query()->findOrFail(22)],
        SystemActivityNotification::class,
        fn (SystemActivityNotification $notification): bool => $notification->event === 'incident_assigned',
    );
});

test('citizens cannot approve reports or trigger automatic dispatch', function (): void {
    $this->actingAs(workflowUser(1, 1))
        ->post(route('review.approve', 81), [])
        ->assertForbidden();

    $this->assertDatabaseCount('dispatches', 0);
});

test('admin cannot select or assign a team whose deployment lacks verification evidence', function () {
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
        ['id' => 14, 'name' => 'East Response Team', 'is_active' => true],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 80,
            'description' => 'Earlier flood response',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 81,
            'description' => 'New flooding report',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 82,
            'description' => 'Verified East response',
            'current_status_id' => 4,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 80,
        'team_id' => 12,
        'assigned_at' => now()->subHour(),
        'dispatched_at' => now()->subMinutes(50),
        'arrived_at' => now()->subMinutes(40),
        'resolved_at' => now()->subMinutes(10),
        'created_at' => now()->subHour(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 302,
        'report_id' => 82,
        'team_id' => 14,
        'assigned_at' => now()->subHour(),
        'dispatched_at' => now()->subMinutes(50),
        'arrived_at' => now()->subMinutes(40),
        'resolved_at' => now()->subMinutes(10),
        'created_at' => now()->subHour(),
        'updated_at' => now(),
    ]);
    DB::table('dispatch_evidence')->insert([
        'dispatch_id' => 302,
        'file_path' => 'dispatch-evidence/verified.jpg',
        'mime_type' => 'image/jpeg',
        'file_size_bytes' => 1024,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(workflowUser(3, 3))
        ->get(route('admin.action-center'))
        ->assertOk()
        ->assertSee('value="12" disabled', false)
        ->assertSee('North Response Team (In action; verification needed)')
        ->assertSee('value="13"', false)
        ->assertSee('South Response Team')
        ->assertSee('value="14">East Response Team', false);

    $response = $this->from(route('admin.action-center'))
        ->actingAs(workflowUser(3, 3))
        ->post(route('admin.dispatches.assign'), [
            'report_id' => 81,
            'team_id' => 12,
        ]);

    $response->assertRedirect(route('admin.action-center'))
        ->assertSessionHasErrors([
            'team_id' => 'That response team is still in action until its verification evidence is submitted.',
        ]);
    $this->assertDatabaseCount('dispatches', 2);
});

test('admin deployment donuts distinguish verified work, teams in action, and available teams', function () {
    DB::connection()->getPdo()->sqliteCreateFunction(
        'YEAR',
        static fn (string $date): int => (int) date('Y', strtotime($date))
    );
    DB::table('severity_levels')->insert([
        'id' => 3,
        'name_en' => 'High',
        'map_color' => '#EF4444',
        'severity_rank' => 3,
    ]);
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
        ['id' => 14, 'name' => 'East Response Team', 'is_active' => true],
        ['id' => 15, 'name' => 'Inactive Response Team', 'is_active' => false],
    ]);
    foreach ([81, 82, 83, 84] as $reportId) {
        DB::table('incident_reports')->insert([
            'id' => $reportId,
            'description' => "Report {$reportId}",
            'current_status_id' => 2,
            'publish_state' => 'published',
            'severity_id' => $reportId === 81 ? 3 : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    DB::table('operational_pins')->insert([
        'team_id' => 12,
        'incident_report_id' => 81,
        'title' => 'Pinned flood hazard',
        'description' => 'Flood water at the crossing.',
        'pin_type' => 'hazard',
        'latitude' => 13.411,
        'longitude' => 121.181,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 81,
        'team_id' => 12,
        'assigned_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 302,
        'report_id' => 82,
        'team_id' => 13,
        'assigned_at' => now()->subMinutes(20),
        'dispatched_at' => now()->subMinutes(18),
        'arrived_at' => now()->subMinutes(15),
        'resolved_at' => now()->subMinutes(10),
        'created_at' => now()->subMinutes(20),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 303,
        'report_id' => 83,
        'team_id' => 13,
        'assigned_at' => now()->subHour(),
        'dispatched_at' => now()->subMinutes(50),
        'arrived_at' => now()->subMinutes(40),
        'resolved_at' => now()->subMinutes(30),
        'created_at' => now()->subHour(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 304,
        'report_id' => 84,
        'team_id' => 14,
        'assigned_at' => now()->subHour(),
        'dispatched_at' => now()->subMinutes(50),
        'arrived_at' => now()->subMinutes(40),
        'resolved_at' => now()->subMinutes(30),
        'created_at' => now()->subHour(),
        'updated_at' => now(),
    ]);
    DB::table('dispatch_evidence')->insert([
        [
            'dispatch_id' => 303,
            'file_path' => 'dispatch-evidence/verification.jpg',
            'mime_type' => 'image/jpeg',
            'file_size_bytes' => 1024,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'dispatch_id' => 304,
            'file_path' => 'dispatch-evidence/verification-east.jpg',
            'mime_type' => 'image/jpeg',
            'file_size_bytes' => 1024,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->actingAs(workflowUser(3, 3))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.export.pdf'))
        ->assertViewHas('pinnedHazards', fn (Collection $pins): bool => $pins->count() === 1
            && $pins->first()->severity_name === 'High'
            && $pins->first()->severity_color === '#EF4444')
        ->assertViewHas('deploymentStats', [
            'verifiedDeployments' => 2,
            'awaitingVerification' => 2,
            'teamsInAction' => 2,
            'availableTeams' => 1,
        ])
        ->assertSee('Completed with evidence (2)')
        ->assertSee('Awaiting evidence (2)')
        ->assertSee('In action (2)')
        ->assertSee('Available (1)')
        ->assertSee('Pinned flood hazard')
        ->assertSee('data: [2, 2]', false)
        ->assertSee('data: [2, 1]', false);
});

test('team leader accounts appear in the admin response team selector', function () {
    DB::table('users')->insert([
        'id' => 22,
        'role_id' => 1,
        'name' => 'Pending Citizen',
        'email' => 'team-leader-candidate@example.test',
        'phone' => '09171234567',
        'password_hash' => 'not-used-in-this-test',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('incident_reports')->insert([
        'id' => 81,
        'description' => 'Flooding near the health center',
        'landmark' => 'Near the health center',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(workflowUser(8, 4))
        ->from(route('superadmin.users'))
        ->post(route('users.updateRole', 22), ['role_id' => 5])
        ->assertRedirect(route('superadmin.users'));

    $team = DB::table('responder_teams')->first();

    $this->actingAs(workflowUser(3, 3))
        ->get(route('admin.action-center'))
        ->assertOk()
        ->assertSee('<option value="'.$team->id.'">'.$team->name.'</option>', false);
});

test('admin team assignments appear on the linked responder and team leader dashboards and stay in sync', function () {
    Storage::fake('local');
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    DB::table('responder_team_members')->insert([
        ['team_id' => 12, 'user_id' => 22, 'full_name' => 'Responder 22', 'is_team_leader' => false],
        ['team_id' => 12, 'user_id' => 55, 'full_name' => 'Team Leader 55', 'is_team_leader' => true],
        ['team_id' => 13, 'user_id' => 23, 'full_name' => 'Responder 23', 'is_team_leader' => false],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 301,
            'description' => 'Flooding near North School',
            'landmark' => 'North School',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 302,
            'description' => 'Flooding near South Bridge',
            'landmark' => 'South Bridge',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $admin = workflowUser(3, 3);
    foreach ([301 => 12, 302 => 13] as $reportId => $teamId) {
        $this->actingAs($admin)
            ->post(route('admin.dispatches.assign'), [
                'report_id' => $reportId,
                'team_id' => $teamId,
            ])
            ->assertRedirect();
    }

    $dispatchId = (int) DB::table('dispatches')->where('report_id', 301)->value('id');
    $responder = workflowUser(22, 2);
    $teamLeader = workflowUser(55, 5);

    $this->actingAs($responder)
        ->get(route('responder.assigned-incidents'))
        ->assertOk()
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->pluck('id')->all() === [301])
        ->assertSee('Flooding near North School');

    $this->actingAs($teamLeader)
        ->get(route('teamleader.dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.dashboard')
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->pluck('id')->all() === [301])
        ->assertSee('Assignments by severity');

    $this->actingAs($teamLeader)
        ->get(route('teamleader.assigned-incidents'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.assigned-incidents')
        ->assertSee('Awaiting responder verification');

    $this->actingAs($teamLeader)
        ->get(route('teamleader.operational-map'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.operational-map')
        ->assertSee('id="teamleader-operational-map"', false);

    $this->actingAs($responder)
        ->post(route('responder.dispatches.resolve', $dispatchId), [
            'evidence_photo' => UploadedFile::fake()->image('verification.jpg'),
        ])
        ->assertRedirect();

    $this->actingAs($teamLeader)
        ->get(route('teamleader.dashboard'))
        ->assertOk()
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->isEmpty())
        ->assertSee('No active assignments for your response teams.');

    $this->actingAs($responder)
        ->get(route('responder.assigned-incidents'))
        ->assertOk()
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->isEmpty());
});

test('team leader pages separate the overview, assignments, and map and prioritize severe assignments', function () {
    seedResponderLogFixture();

    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 55,
        'full_name' => 'Team Leader 55',
        'is_team_leader' => true,
    ]);
    DB::table('severity_levels')->insert([
        'id' => 2,
        'name_en' => 'Low',
        'map_color' => '#10B981',
        'severity_rank' => 1,
    ]);
    DB::table('incident_reports')->insert([
        'id' => 602,
        'description' => 'Minor flooding near the riverside.',
        'landmark' => 'Riverside',
        'latitude' => 13.412,
        'longitude' => 121.181,
        'current_status_id' => 2,
        'publish_state' => 'published',
        'hazard_type_id' => 1,
        'severity_id' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 702,
        'report_id' => 602,
        'team_id' => 12,
        'assigned_at' => now()->addMinute(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('operational_pins')->insert([
        'team_id' => 12,
        'incident_report_id' => 601,
        'created_by' => 55,
        'title' => 'Team pinned hazard',
        'description' => 'Flood water at the bridge.',
        'pin_type' => 'hazard',
        'latitude' => 13.413,
        'longitude' => 121.182,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $teamLeader = workflowUser(55, 5);

    $this->actingAs($teamLeader)
        ->get(route('teamleader.dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.dashboard')
        ->assertViewHas('operationalPins', fn (Collection $pins): bool => $pins->contains(
            fn (object $pin): bool => $pin->title === 'Team pinned hazard'
                && $pin->severity_name === 'High'
                && $pin->severity_color === '#DC2626',
        ))
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->pluck('id')->all() === [601, 602])
        ->assertSee('Assignments by severity')
        ->assertSee('High / critical')
        ->assertSee('id="teamleader-operational-map"', false)
        ->assertSee('map.fitBounds', false);

    $this->actingAs($teamLeader)
        ->get(route('teamleader.assigned-incidents'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.assigned-incidents')
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->pluck('id')->all() === [601, 602])
        ->assertSee('Flooding observed near the public market.')
        ->assertSee('Minor flooding near the riverside.');

    $this->actingAs($teamLeader)
        ->get(route('teamleader.operational-map'))
        ->assertOk()
        ->assertViewIs('dashboard.teamleader.operational-map')
        ->assertViewHas('assignedIncidents', fn (Collection $assignments): bool => $assignments->pluck('id')->all() === [601, 602])
        ->assertSee('id="teamleader-operational-map"', false)
        ->assertSee('map.fitBounds', false)
        ->assertSee('assignmentMarkers[0].openPopup()', false);
});

test('responder dashboard shows an overview separate from incident work and field reports', function () {
    seedResponderLogFixture();
    DB::table('operational_pins')->insert([
        'team_id' => 12,
        'incident_report_id' => 601,
        'created_by' => 55,
        'title' => 'Responder map hazard',
        'description' => 'Flooding at the market.',
        'pin_type' => 'hazard',
        'latitude' => 13.414,
        'longitude' => 121.183,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.responder.dashboard')
        ->assertViewHas('operationalHazards', fn (Collection $pins): bool => $pins->count() === 1
            && $pins->first()->title === 'Responder map hazard'
            && $pins->first()->severity_name === 'High'
            && $pins->first()->severity_color === '#DC2626')
        ->assertSee('Responder map hazard')
        ->assertSee('pin.severity_color ||', false)
        ->assertSee('Operational overview for incidents assigned to your response teams.')
        ->assertSee(route('responder.assigned-incidents'))
        ->assertSee(route('responder.field-reports'))
        ->assertSee('Submit field report')
        ->assertSee(route('responder.assigned-incidents').'#dispatch-701')
        ->assertDontSee('name="actual_conditions"', false);
});

test('responders get a dedicated assigned incident workbench', function () {
    seedResponderLogFixture();

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.assigned-incidents'))
        ->assertOk()
        ->assertViewIs('dashboard.responder.assigned-incidents')
        ->assertSee('Flooding observed near the public market.')
        ->assertSee('id="dispatch-701"', false)
        ->assertSee('Actual conditions observed')
        ->assertDontSee('Additional Field Reports');
});

test('responders get a separate field report history with authorized evidence links', function () {
    $fixture = seedResponderLogFixture();

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.field-reports'))
        ->assertOk()
        ->assertViewIs('dashboard.responder.field-reports')
        ->assertSee('Water is rising around the market entrance.')
        ->assertSee('Keep the east access road clear.')
        ->assertSee(route('responder.field-reports.photos.show', [$fixture['fieldReportId'], 901]))
        ->assertDontSee('name="actual_conditions"', false);
});

test('non-responders cannot access the responder field report page', function () {
    $this->actingAs(workflowUser(7, 1))
        ->get(route('responder.field-reports'))
        ->assertForbidden();
});

test('responders see a View Log link for assignments on their teams', function () {
    $fixture = seedResponderLogFixture();

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.history'))
        ->assertOk()
        ->assertSee('data-label="Incident Date / Time"', false)
        ->assertSee(route('responder.history.show', $fixture['dispatchId']))
        ->assertSee(route('responder.history.export.pdf'));
});

test('responders can download an ALERTA-branded operation history CSV', function () {
    seedResponderLogFixture();
    DB::table('incident_reports')->where('id', 601)->update(['description' => '=1+1']);

    $response = $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.history.export'));

    $response->assertOk()
        ->assertDownload()
        ->assertStreamed();

    $contents = $response->streamedContent();

    expect(str_starts_with($contents, "\xEF\xBB\xBF"))->toBeTrue();
    expect($contents)
        ->toContain('"ALERTA - FLOOD HAZARD REPORTING SYSTEM"')
        ->toContain('"Barangay Bucayao, Calapan City, Oriental Mindoro"')
        ->toContain('"Responder Operation History Summary"')
        ->toContain('"Generated by:","Workflow User"')
        ->toContain('"Incident ID"')
        ->toContain('"Assigned At"')
        ->toContain('"Resolved At"')
        ->toContain("'=1+1")
        ->toContain('"Total Operations:",1')
        ->toContain('"Prepared by:","Workflow User"')
        ->toContain('"Noted by:",____________________')
        ->toContain('"*** End of Report ***"');
});

test('responders can download a branded PDF of their operation history', function () {
    seedResponderLogFixture();

    $response = $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.history.export.pdf'));

    $response->assertOk()
        ->assertDownload()
        ->assertStreamed();

    expect($response->streamedContent())
        ->toStartWith('%PDF-1.4')
        ->toContain('ALERTA')
        ->toContain('Responder Operation History Summary')
        ->toContain('Incident ID')
        ->toContain('AL-0601')
        ->toContain('Flooding observed near the public market.')
        ->toContain('Page 1 of 1')
        ->toEndWith('%%EOF');
});

test('responders can open the detailed log for an assignment on their team', function () {
    $fixture = seedResponderLogFixture();

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.history.show', $fixture['dispatchId']))
        ->assertOk()
        ->assertViewIs('dashboard.responder.history-show')
        ->assertSee('Check the market entrance.')
        ->assertSee('Water is rising around the market entrance.')
        ->assertSee('Keep the east access road clear.');
});

test('responders cannot open an assignment log outside their team', function () {
    $fixture = seedResponderLogFixture();
    DB::table('responder_teams')->insert([
        'id' => 13,
        'name' => 'South Response Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 13,
        'user_id' => 23,
        'full_name' => 'Responder 23',
        'is_team_leader' => false,
    ]);

    $this->actingAs(workflowUser(23, 2))
        ->get(route('responder.history.show', $fixture['dispatchId']))
        ->assertNotFound();
});

test('team leaders can create operational pins from their dashboard', function () {
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'Delta Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 55,
        'full_name' => 'Team Leader 55',
        'is_team_leader' => true,
    ]);
    $teamLeader = workflowUser(55, 5);

    $this->followingRedirects()
        ->actingAs($teamLeader)
        ->from(route('teamleader.operational-map'))
        ->post(route('teamleader.pins.store'), [
            'team_id' => 12,
            'title' => 'Temporary safe point',
            'pin_type' => 'checkpoint',
            'latitude' => '13.4110000',
            'longitude' => '121.1800000',
        ])
        ->assertOk()
        ->assertSee('Operational map pin created.')
        ->assertSee('Click the map to choose the pin location, or enter coordinates below.')
        ->assertViewIs('dashboard.teamleader.operational-map')
        ->assertViewHas('operationalPins', fn (Collection $pins): bool => $pins->contains(
            fn (object $pin): bool => $pin->title === 'Temporary safe point',
        ));

    $this->assertDatabaseHas('operational_pins', [
        'team_id' => 12,
        'created_by' => 55,
        'title' => 'Temporary safe point',
        'pin_type' => 'checkpoint',
        'status' => 'active',
    ]);

});

test('team leaders see a location error when an operational pin is outside the city', function () {
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'Delta Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 55,
        'full_name' => 'Team Leader 55',
        'is_team_leader' => true,
    ]);
    $teamLeader = workflowUser(55, 5);

    $this->followingRedirects()
        ->actingAs($teamLeader)
        ->from(route('teamleader.operational-map'))
        ->post(route('teamleader.pins.store'), [
            'team_id' => 12,
            'title' => 'Out of bounds point',
            'pin_type' => 'checkpoint',
            'latitude' => '13.4100000',
            'longitude' => '121.2500000',
        ])
        ->assertOk()
        ->assertSee('The operational pin must be within Calapan City.')
        ->assertSee('value="13.4100000"', false);

    $this->assertDatabaseMissing('operational_pins', [
        'title' => 'Out of bounds point',
    ]);
});

test('citizens see advisory messages separately from their report notifications', function () {
    DB::table('incident_reports')->insert([
        [
            'id' => 101,
            'reporter_id' => 1,
            'description' => 'My submitted report',
            'landmark' => 'Near my home',
            'current_status_id' => 1,
            'publish_state' => 'pending_review',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 102,
            'reporter_id' => 2,
            'description' => 'Another citizen report',
            'landmark' => 'Near another home',
            'current_status_id' => 4,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 103,
            'reporter_id' => 1,
            'description' => 'My approved report',
            'landmark' => 'Near the clinic',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 104,
            'reporter_id' => 1,
            'description' => 'My responding report',
            'landmark' => 'Near the market',
            'current_status_id' => 3,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 105,
            'reporter_id' => 1,
            'description' => 'My resolved report',
            'landmark' => 'Near the bridge',
            'current_status_id' => 4,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
    DB::table('advisories')->insert([
        [
            'type' => 'advisory',
            'incident_report_id' => null,
            'audience_role_id' => null,
            'title_en' => 'Community safety bulletin',
            'body_en' => 'Stay clear of floodwater.',
            'title_fil' => 'Pabatid',
            'body_fil' => 'Iwasan ang baha.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'type' => 'evacuation_order',
            'incident_report_id' => null,
            'audience_role_id' => null,
            'title_en' => 'Citywide evacuation order',
            'body_en' => 'Move to the nearest evacuation center.',
            'title_fil' => 'Utos ng paglikas',
            'body_fil' => 'Pumunta sa pinakamalapit na evacuation center.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'type' => 'all_clear',
            'incident_report_id' => null,
            'audience_role_id' => null,
            'title_en' => 'Citywide all-clear',
            'body_en' => 'The emergency has passed.',
            'title_fil' => 'Ligtas na',
            'body_fil' => 'Lumipas na ang emergency.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'type' => 'all_clear',
            'incident_report_id' => 102,
            'audience_role_id' => null,
            'title_en' => 'Another report resolved',
            'body_en' => 'This notice is for another citizen.',
            'title_fil' => 'Resolved',
            'body_fil' => 'Resolved',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'type' => 'all_clear',
            'incident_report_id' => 105,
            'audience_role_id' => null,
            'title_en' => 'Your hazard is resolved',
            'body_en' => 'The response team resolved your report.',
            'title_fil' => 'Nalutas na',
            'body_fil' => 'Nalutas na',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $response = $this->actingAs(workflowUser(1, 1))->get(route('advisories.index'));

    $response->assertOk()
        ->assertSee('Advisories')
        ->assertSee('Citywide evacuation order')
        ->assertSee('Citywide all-clear')
        ->assertSee('Your hazard is resolved')
        ->assertSee('Community safety bulletin')
        ->assertDontSee('My submitted report')
        ->assertDontSee('My approved report')
        ->assertDontSee('My responding report')
        ->assertDontSee('My resolved report')
        ->assertDontSee('Report submitted')
        ->assertDontSee('Responders are responding')
        ->assertDontSee('Another citizen report')
        ->assertDontSee('Another report resolved');

    DB::table('notifications')->insert([
        'id' => '018f47e2-7b11-7ac0-bd82-17d84065a101',
        'type' => SystemActivityNotification::class,
        'notifiable_type' => User::class,
        'notifiable_id' => 1,
        'data' => json_encode([
            'event' => 'incident_approved',
            'title_en' => 'Report approved',
            'title_fil' => 'Naaprubahan ang ulat',
            'body_en' => 'Your submitted report was approved.',
            'body_fil' => 'Naaprubahan ang iyong isinumiteng ulat.',
        ], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(workflowUser(1, 1))
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Report approved')
        ->assertSee('Your submitted report was approved.')
        ->assertDontSee('Community safety bulletin');

    $this->actingAs(workflowUser(1, 1))
        ->post(route('notifications.read', '018f47e2-7b11-7ac0-bd82-17d84065a101'))
        ->assertRedirect();
    $this->assertNotNull(DB::table('notifications')
        ->where('id', '018f47e2-7b11-7ac0-bd82-17d84065a101')
        ->value('read_at'));

    DB::table('notifications')->insert([
        'id' => '018f47e2-7b11-7ac0-bd82-17d84065a102',
        'type' => SystemActivityNotification::class,
        'notifiable_type' => User::class,
        'notifiable_id' => 2,
        'data' => json_encode(['title_en' => 'Another user notification'], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->actingAs(workflowUser(1, 1))
        ->post(route('notifications.read', '018f47e2-7b11-7ac0-bd82-17d84065a102'))
        ->assertNotFound();
});

test('notification bell counts unread reports and advisories for the signed-in user', function () {
    insertWorkflowAccount(21, 1, 'Resident');
    insertWorkflowAccount(22, 1, 'Another resident');
    insertWorkflowAccount(23, 1, 'Resident without notifications');

    $makeNotification = static function (
        string $id,
        int $userId,
        string $referenceType,
        ?string $readAt = null,
    ): array {
        return [
            'id' => $id,
            'type' => SystemActivityNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $userId,
            'data' => json_encode([
                'reference_type' => $referenceType,
                'reference_id' => 21,
            ], JSON_THROW_ON_ERROR),
            'read_at' => $readAt,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    };

    DB::table('notifications')->insert([
        $makeNotification('018f47e2-7b11-7ac0-bd82-17d84065a201', 21, 'incident_report'),
        $makeNotification('018f47e2-7b11-7ac0-bd82-17d84065a202', 21, 'advisory'),
        $makeNotification('018f47e2-7b11-7ac0-bd82-17d84065a203', 21, 'responder_team'),
        $makeNotification('018f47e2-7b11-7ac0-bd82-17d84065a204', 21, 'incident_report', now()),
        $makeNotification('018f47e2-7b11-7ac0-bd82-17d84065a205', 22, 'incident_report'),
    ]);

    $this->actingAs(User::query()->findOrFail(21))
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('class="notification-badge" aria-hidden="true">2</span>', false)
        ->assertSee('aria-label="Notifications, 2 unread"', false);

    $this->actingAs(User::query()->findOrFail(22))
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('class="notification-badge" aria-hidden="true">1</span>', false);

    $this->actingAs(User::query()->findOrFail(23))
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertDontSee('class="notification-badge"', false);
});

test('responder incident notification details open the assigned report instead of a stale advisory URL', function () {
    $fixture = seedResponderLogFixture();
    $notificationId = '018f47e2-7b11-7ac0-bd82-17d84065a301';

    DB::table('notifications')->insert([
        [
            'id' => $notificationId,
            'type' => SystemActivityNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => 22,
            'data' => json_encode([
                'title_en' => 'Incident Resolved: Clogged Drain',
                'body_en' => 'The response team resolved the incident.',
                'reference_type' => 'incident_report',
                'reference_id' => $fixture['incidentId'],
                'url' => route('advisories.index'),
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => '018f47e2-7b11-7ac0-bd82-17d84065a302',
            'type' => SystemActivityNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => 22,
            'data' => json_encode([
                'title_en' => 'Community advisory',
                'reference_type' => 'advisory',
                'reference_id' => 901,
                'url' => route('advisories.index'),
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->actingAs(workflowUser(22, 2))
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('href="'.route('notifications.incidents.show', $fixture['incidentId']).'"', false)
        ->assertSee('href="'.route('advisories.index').'"', false);

    $this->get(route('notifications.incidents.show', $fixture['incidentId']))
        ->assertRedirect(route('responder.history.show', $fixture['dispatchId']));

    $this->get(route('responder.history.show', $fixture['dispatchId']))
        ->assertOk()
        ->assertSee('Flooding observed near the public market.')
        ->assertSee('Water is rising around the market entrance.');
});

test('citizen and admin incident notifications retain their authorized detail destinations', function (
    int $userId,
    int $roleId,
    string $destination,
): void {
    $this->actingAs(workflowUser($userId, $roleId))
        ->get(route('notifications.incidents.show', 601))
        ->assertRedirect(route($destination, 601));
})->with([
    'citizen report details' => [1, 1, 'incidents.show'],
    'admin report review' => [3, 3, 'review.show'],
]);

test('superadmins cannot use notification links to access incident details', function () {
    $this->actingAs(workflowUser(44, 4))
        ->get(route('notifications.incidents.show', 601))
        ->assertNotFound();
});

test('team leaders can view incident details only for their assigned teams', function () {
    $fixture = seedResponderLogFixture();
    DB::table('responder_team_members')->insert([
        'team_id' => $fixture['teamId'],
        'user_id' => 55,
        'full_name' => 'Team Leader 55',
        'is_team_leader' => true,
    ]);

    $this->actingAs(workflowUser(55, 5))
        ->get(route('notifications.incidents.show', $fixture['incidentId']))
        ->assertRedirect(route('teamleader.history.show', $fixture['dispatchId']));

    $this->get(route('teamleader.history.show', $fixture['dispatchId']))
        ->assertOk()
        ->assertSee('Flooding observed near the public market.')
        ->assertSee(
            'href="'.route('teamleader.field-reports.photos.show', [$fixture['fieldReportId'], 901]).'"',
            false,
        );

    $this->actingAs(workflowUser(56, 5))
        ->get(route('notifications.incidents.show', $fixture['incidentId']))
        ->assertNotFound();
});

test('guests can still view community advisories', function () {
    DB::table('advisories')->insert([
        [
            'type' => 'advisory',
            'incident_report_id' => null,
            'audience_role_id' => null,
            'title_en' => 'Community safety bulletin',
            'body_en' => 'Stay clear of floodwater.',
            'title_fil' => 'Pabatid',
            'body_fil' => 'Iwasan ang baha.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'type' => 'advisory',
            'incident_report_id' => null,
            'audience_role_id' => 2,
            'title_en' => 'Responder-only advisory',
            'body_en' => 'This message is for responders.',
            'title_fil' => 'Pabatid para sa responder',
            'body_fil' => 'Pabatid para sa responder.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->get(route('advisories.index'))
        ->assertOk()
        ->assertSee('Advisories')
        ->assertSee('Community safety bulletin')
        ->assertDontSee('Responder-only advisory');
});

test('team leader advisories are mirrored to linked responders only', function () {
    $audiences = [
        1 => ['Citizen-only advisory', 'advisories.index'],
        2 => ['Responder-only advisory', 'responder.advisories'],
        3 => ['Admin-only advisory', 'advisories.index'],
        4 => ['Superadmin-only advisory', 'advisories.index'],
        5 => ['Team-leader-only advisory', 'teamleader.advisories'],
    ];

    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 102,
        'full_name' => 'Responder 102',
        'is_team_leader' => false,
    ]);

    foreach ($audiences as $roleId => [$title]) {
        DB::table('advisories')->insert([
            'type' => 'advisory',
            'incident_report_id' => null,
            'audience_role_id' => $roleId,
            'title_en' => $title,
            'body_en' => 'Role-targeted notice.',
            'title_fil' => $title,
            'body_fil' => 'Pabatid ayon sa role.',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    DB::table('advisories')->insert([
        'type' => 'advisory',
        'incident_report_id' => null,
        'audience_role_id' => null,
        'title_en' => 'Everyone advisory',
        'body_en' => 'This message is public.',
        'title_fil' => 'Pabatid para sa lahat',
        'body_fil' => 'Pabatid para sa lahat.',
        'status' => 'sent',
        'sent_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($audiences as $roleId => [$title, $routeName]) {
        $response = $this->actingAs(workflowUser(100 + $roleId, $roleId))
            ->get(route($routeName));

        $response->assertOk()
            ->assertSee($title)
            ->assertSee('Everyone advisory');

        foreach ($audiences as $otherRoleId => [$otherTitle]) {
            if ($otherRoleId !== $roleId && ! ($roleId === 2 && $otherRoleId === 5)) {
                $response->assertDontSee($otherTitle);
            }
        }
    }

    $this->actingAs(workflowUser(202, 2))
        ->get(route('responder.advisories'))
        ->assertOk()
        ->assertDontSee('Team-leader-only advisory');
});

test('manually reviewed translations are preserved', function () {
    Http::preventStrayRequests();

    $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'publish',
            'type' => 'advisory',
            'audience_type' => 'everyone',
            'source_language' => 'en',
            'title_original' => 'Flood Warning',
            'body_original' => 'Move to higher ground.',
            'title_en' => 'Flood Warning',
            'body_en' => 'Move to higher ground.',
            'title_fil' => 'Babala sa Baha',
            'body_fil' => 'Pumunta sa mas mataas na lugar.',
            'translation_reviewed' => '1',
        ])
        ->assertRedirect(route('admin.advisories'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('advisories', [
        'title_en' => 'Flood Warning',
        'title_fil' => 'Babala sa Baha',
        'body_en' => 'Move to higher ground.',
        'body_fil' => 'Pumunta sa mas mataas na lugar.',
        'original_language' => 'en',
        'translation_status' => 'reviewed',
    ]);
});

test('translation failures return a retryable service error', function () {
    config([
        'services.translation.provider' => 'google',
        'services.translation.google_api_key' => 'test-google-key',
        'services.translation.libretranslate_url' => 'https://libretranslate.example/translate',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        '*translation.googleapis.com/language/translate/v2*' => Http::response([], 503),
        'libretranslate.example/translate' => Http::response([], 503),
    ]);

    $this->actingAs(workflowUser(3, 3))
        ->postJson(route('admin.advisories.translate'), [
            'source_language' => 'en',
            'title_original' => 'Heavy Rain',
            'body_original' => 'Stay indoors.',
        ])
        ->assertStatus(503)
        ->assertJson([
            'status' => 'failed',
        ])
        ->assertJsonStructure(['message']);
});

test('advisories translate from English to Filipino and update translations when edited', function () {
    config([
        'services.translation.provider' => 'google',
        'services.translation.google_api_key' => 'test-google-key',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'translation.googleapis.com/language/translate/v2*' => Http::sequence()
            ->push(['data' => ['translations' => [['translatedText' => 'Malakas na Babala sa Ulan']]]])
            ->push(['data' => ['translations' => [['translatedText' => 'Manatili sa loob at iwasan ang matataas na palapag.']]]])
            ->push(['data' => ['translations' => [['translatedText' => 'Updated English Title']]]])
            ->push(['data' => ['translations' => [['translatedText' => 'Updated English message text.']]]]),
    ]);

    $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'publish',
            'type' => 'advisory',
            'audience_type' => 'everyone',
            'source_language' => 'en',
            'title_original' => 'Heavy Rainfall Warning',
            'body_original' => 'Stay indoors and avoid low-lying areas.',
        ])
        ->assertRedirect(route('admin.advisories'))
        ->assertSessionHas('success');

    $advisoryId = (int) DB::table('advisories')->value('id');
    $this->assertDatabaseHas('advisories', [
        'id' => $advisoryId,
        'title_en' => 'Heavy Rainfall Warning',
        'title_fil' => 'Malakas na Babala sa Ulan',
        'body_en' => 'Stay indoors and avoid low-lying areas.',
        'body_fil' => 'Manatili sa loob at iwasan ang matataas na palapag.',
        'original_language' => 'en',
        'original_title' => 'Heavy Rainfall Warning',
        'original_message' => 'Stay indoors and avoid low-lying areas.',
    ]);

    $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->put(route('admin.advisories.update', $advisoryId), [
            'type' => 'advisory',
            'audience_type' => 'everyone',
            'source_language' => 'fil',
            'title_original' => 'Bagong Babala sa Bagyo',
            'body_original' => 'Manatili sa ligtas na lugar.',
            'translation_reviewed' => '0',
        ])
        ->assertRedirect(route('admin.advisories'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('advisories', [
        'id' => $advisoryId,
        'title_fil' => 'Bagong Babala sa Bagyo',
        'body_fil' => 'Manatili sa ligtas na lugar.',
        'title_en' => 'Updated English Title',
        'body_en' => 'Updated English message text.',
        'original_language' => 'fil',
        'original_title' => 'Bagong Babala sa Bagyo',
        'original_message' => 'Manatili sa ligtas na lugar.',
    ]);
});

test('admin cannot publish an advisory for an unknown audience type', function () {
    $response = $this->actingAs(workflowUser(3, 3))
        ->from(route('admin.advisories'))
        ->post(route('admin.advisories.store'), [
            'publish_action' => 'publish',
            'type' => 'advisory',
            'audience_type' => 'unknown',
            'title_en' => 'Invalid audience notice',
            'body_en' => 'This notice should not be published.',
            'title_fil' => 'Di-wastong pabatid',
            'body_fil' => 'Hindi dapat mailathala ang pabatid na ito.',
        ]);

    $response->assertRedirect(route('admin.advisories'))
        ->assertSessionHasErrors('audience_type');

    $this->assertDatabaseCount('advisories', 0);
});

test('only administrators can publish advisories or assign teams', function () {
    $citizen = workflowUser(1, 1);

    $this->actingAs($citizen)
        ->post(route('admin.advisories.store'), [])
        ->assertForbidden();

    $this->post(route('admin.dispatches.assign'), [])
        ->assertForbidden();
});

test('responders and team leaders only see assignment notices for linked teams', function () {
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    DB::table('responder_team_members')->insert([
        ['team_id' => 12, 'user_id' => 22, 'full_name' => 'Responder 22', 'is_team_leader' => false],
        ['team_id' => 12, 'user_id' => 55, 'full_name' => 'Team Leader 55', 'is_team_leader' => true],
    ]);
    DB::table('incident_reports')->insert([
        [
            'id' => 201,
            'description' => 'Flooding near the road',
            'landmark' => 'Near North School',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 202,
            'description' => 'Flooding near the river',
            'landmark' => 'Near South Bridge',
            'current_status_id' => 2,
            'publish_state' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
    DB::table('dispatches')->insert([
        [
            'report_id' => 201,
            'team_id' => 12,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'report_id' => 202,
            'team_id' => 13,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.advisories'))
        ->assertOk()
        ->assertSee('Near North School')
        ->assertDontSee('Near South Bridge');

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.assigned-incidents'))
        ->assertOk()
        ->assertSee('Actual conditions observed')
        ->assertSee('Submit field report')
        ->assertDontSee('Accept assignment')
        ->assertSee('Near North School');

    $this->actingAs(workflowUser(55, 5))
        ->get(route('teamleader.advisories'))
        ->assertOk()
        ->assertSee('Near North School')
        ->assertDontSee('Near South Bridge');
});

test('assigned responder can verify a report with a photo and publish its linked all-clear notice', function () {
    Storage::fake('local');
    $responder = workflowUser(22, 2);
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 22,
        'full_name' => 'Responder 22',
        'is_team_leader' => false,
    ]);
    DB::table('incident_reports')->insert([
        'id' => 201,
        'reporter_id' => 1,
        'description' => 'Flooding near the road',
        'landmark' => 'Near North School',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 201,
        'team_id' => 12,
        'assigned_at' => now()->subMinutes(2),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $resolveResponse = $this->actingAs($responder)->post(route('responder.dispatches.resolve', 301), [
        'evidence_photo' => UploadedFile::fake()->image('verification.jpg'),
    ]);
    $resolveResponse->assertRedirect()
        ->assertSessionHas('success', 'Incident marked addressed. Verification photo saved and an all-clear advisory is available to its reporter.');
    $this->assertDatabaseHas('incident_reports', [
        'id' => 201,
        'current_status_id' => 4,
    ]);
    $this->assertDatabaseHas('advisories', [
        'type' => 'all_clear',
        'incident_report_id' => 201,
        'body_en' => 'The hazard reported at Near North School has been resolved by the response team.',
        'status' => 'sent',
    ]);
    expect(DB::table('dispatches')->where('id', 301)->value('dispatched_at'))->not->toBeNull();
    expect(DB::table('dispatches')->where('id', 301)->value('arrived_at'))->not->toBeNull();
    expect(DB::table('dispatches')->where('id', 301)->value('resolved_at'))->not->toBeNull();

    $evidence = DB::table('dispatch_evidence')->where('dispatch_id', 301)->first();
    expect($evidence)->not->toBeNull()
        ->and($evidence->uploaded_by)->toBe(22)
        ->and($evidence->mime_type)->toBe('image/jpeg');
    Storage::disk('local')->assertExists($evidence->file_path);
});

test('responders cannot resolve an incident with a photograph alone', function () {
    Storage::fake('local');
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        [
            'team_id' => 12,
            'user_id' => 22,
            'full_name' => 'Responder 22',
            'is_team_leader' => false,
        ],
        [
            'team_id' => 12,
            'user_id' => 55,
            'full_name' => 'Team Leader 55',
            'is_team_leader' => true,
        ],
    ]);
    DB::table('incident_reports')->insert([
        'id' => 201,
        'reporter_id' => 1,
        'description' => 'Flooding near the road',
        'landmark' => 'Near North School',
        'current_status_id' => 4,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 201,
        'team_id' => 12,
        'assigned_at' => now()->subHour(),
        'dispatched_at' => now()->subMinutes(50),
        'arrived_at' => now()->subMinutes(40),
        'resolved_at' => now()->subMinutes(10),
        'created_at' => now()->subHour(),
        'updated_at' => now(),
    ]);
    DB::table('advisories')->insert([
        'type' => 'all_clear',
        'incident_report_id' => 201,
        'title_en' => 'Incident Resolved: Flooding near the road',
        'body_en' => 'The hazard reported at Near North School has been resolved by the response team.',
        'title_fil' => 'Nalutas na ang Insidente',
        'body_fil' => 'Nalutas na.',
        'status' => 'sent',
        'sent_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $resolvedAt = DB::table('dispatches')->where('id', 301)->value('resolved_at');

    $this->actingAs(workflowUser(22, 2))
        ->get(route('responder.assigned-incidents'))
        ->assertOk()
        ->assertSee('Flooding near the road')
        ->assertSee('Actual conditions observed')
        ->assertSee('Submit field report');
    $this->actingAs(workflowUser(55, 5))
        ->get(route('teamleader.dashboard'))
        ->assertOk()
        ->assertSee('Awaiting responder verification');

    $this->actingAs(workflowUser(22, 2))
        ->post(route('responder.dispatches.field-report', 301), [
            'operation_status' => 'resolved',
            'field_evidence' => [UploadedFile::fake()->image('verification.jpg')],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors([
            'actual_conditions',
            'confirmed_hazard_type_id',
            'verified_severity_id',
        ]);

    $this->assertDatabaseCount('responder_field_reports', 0);
    $this->assertDatabaseCount('responder_field_report_photos', 0);
    $this->assertDatabaseCount('advisories', 1);
    expect(DB::table('dispatches')->where('id', 301)->value('resolved_at'))->toBe($resolvedAt);
});

test('responder cannot verify a dispatch assigned to a different team', function () {
    Storage::fake('local');
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 13,
        'user_id' => 22,
        'full_name' => 'Responder 22',
        'is_team_leader' => false,
    ]);
    DB::table('incident_reports')->insert([
        'id' => 201,
        'description' => 'Flooding near the road',
        'landmark' => 'Near North School',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 201,
        'team_id' => 12,
        'assigned_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs(workflowUser(22, 2))
        ->post(route('responder.dispatches.resolve', 301), [
            'evidence_photo' => UploadedFile::fake()->image('verification.jpg'),
        ]);

    $response->assertNotFound();
    $this->assertDatabaseHas('dispatches', [
        'id' => 301,
        'dispatched_at' => null,
    ]);
    $this->assertDatabaseCount('dispatch_evidence', 0);
    expect(Storage::disk('local')->allFiles('dispatch-evidence'))->toBe([]);
});

test('responder must submit a valid verification photo', function (array $payload, string $expectedMessage) {
    Storage::fake('local');
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 22,
        'full_name' => 'Responder 22',
        'is_team_leader' => false,
    ]);
    DB::table('incident_reports')->insert([
        'id' => 201,
        'description' => 'Flooding near the road',
        'landmark' => 'Near North School',
        'current_status_id' => 2,
        'publish_state' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('dispatches')->insert([
        'id' => 301,
        'report_id' => 201,
        'team_id' => 12,
        'assigned_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs(workflowUser(22, 2))
        ->post(route('responder.dispatches.resolve', 301), $payload);

    $response->assertRedirect()
        ->assertSessionHasErrors(['evidence_photo' => $expectedMessage]);
    $this->assertDatabaseHas('incident_reports', [
        'id' => 201,
        'current_status_id' => 2,
    ]);
    $this->assertDatabaseHas('dispatches', [
        'id' => 301,
        'dispatched_at' => null,
        'arrived_at' => null,
        'resolved_at' => null,
    ]);
    $this->assertDatabaseCount('dispatch_evidence', 0);
    $this->assertDatabaseCount('advisories', 0);
    expect(Storage::disk('local')->allFiles('dispatch-evidence'))->toBe([]);
})->with([
    'missing photo' => [[], 'The evidence photo field is required.'],
    'non-image file' => [
        ['evidence_photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
        'The evidence photo field must be an image.',
    ],
]);

test('team leader restores an existing responder membership instead of duplicating it', function () {
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    insertWorkflowAccount(55, 5, 'Team Leader');
    insertWorkflowAccount(22, 2, 'Responder One');
    DB::table('responder_team_members')->insert([
        [
            'id' => 60,
            'team_id' => 12,
            'user_id' => 55,
            'full_name' => 'Team Leader',
            'is_team_leader' => true,
            'deleted_at' => null,
        ],
        [
            'id' => 61,
            'team_id' => 12,
            'user_id' => 22,
            'full_name' => 'Old Responder Name',
            'is_team_leader' => false,
            'deleted_at' => now()->subDay(),
        ],
    ]);

    $response = $this->from(route('teamleader.advisories'))
        ->actingAs(workflowUser(55, 5))
        ->post(route('teamleader.responders.store'), [
            'team_id' => 12,
            'user_id' => 22,
        ]);

    $response->assertRedirect(route('teamleader.advisories'))
        ->assertSessionHas('success', 'Responder added to your team.');
    $this->assertDatabaseHas('responder_team_members', [
        'id' => 61,
        'team_id' => 12,
        'user_id' => 22,
        'full_name' => 'Responder One',
        'position_title' => 'Responder',
        'deleted_at' => null,
    ]);
    expect(DB::table('responder_team_members')->where('team_id', 12)->where('user_id', 22)->count())->toBe(1);
});

test('team leader cannot add an account that is not an active responder', function () {
    DB::table('responder_teams')->insert([
        'id' => 12,
        'name' => 'North Response Team',
        'is_active' => true,
    ]);
    insertWorkflowAccount(55, 5, 'Team Leader');
    insertWorkflowAccount(22, 1, 'Citizen');
    DB::table('responder_team_members')->insert([
        'team_id' => 12,
        'user_id' => 55,
        'full_name' => 'Team Leader',
        'is_team_leader' => true,
    ]);

    $response = $this->actingAs(workflowUser(55, 5))
        ->post(route('teamleader.responders.store'), [
            'team_id' => 12,
            'user_id' => 22,
        ]);

    $response->assertNotFound();
    $this->assertDatabaseCount('responder_team_members', 1);
});

test('team leader cannot add responders to a team they do not lead', function () {
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    insertWorkflowAccount(55, 5, 'Team Leader');
    insertWorkflowAccount(56, 5, 'Other Team Leader');
    insertWorkflowAccount(22, 2, 'Responder One');
    DB::table('responder_team_members')->insert([
        [
            'team_id' => 12,
            'user_id' => 55,
            'full_name' => 'Team Leader',
            'is_team_leader' => true,
        ],
        [
            'team_id' => 13,
            'user_id' => 56,
            'full_name' => 'Other Team Leader',
            'is_team_leader' => true,
        ],
    ]);

    $response = $this->actingAs(workflowUser(55, 5))
        ->post(route('teamleader.responders.store'), [
            'team_id' => 13,
            'user_id' => 22,
        ]);

    $response->assertNotFound();
    $this->assertDatabaseCount('responder_team_members', 2);
});

test('team leader removes only responder memberships from teams they lead', function () {
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    insertWorkflowAccount(55, 5, 'Team Leader');
    insertWorkflowAccount(56, 5, 'Other Team Leader');
    DB::table('responder_team_members')->insert([
        [
            'id' => 60,
            'team_id' => 12,
            'user_id' => 55,
            'full_name' => 'Team Leader',
            'is_team_leader' => true,
        ],
        [
            'id' => 61,
            'team_id' => 13,
            'user_id' => 56,
            'full_name' => 'Other Team Leader',
            'is_team_leader' => true,
        ],
        [
            'id' => 62,
            'team_id' => 12,
            'user_id' => 22,
            'full_name' => 'Responder One',
            'is_team_leader' => false,
        ],
        [
            'id' => 63,
            'team_id' => 13,
            'user_id' => 23,
            'full_name' => 'Responder Two',
            'is_team_leader' => false,
        ],
    ]);

    $this->from(route('teamleader.advisories'))
        ->actingAs(workflowUser(55, 5))
        ->delete(route('teamleader.responders.destroy', 62))
        ->assertRedirect(route('teamleader.advisories'))
        ->assertSessionHas('success', 'Responder removed from your team.');

    $this->actingAs(workflowUser(55, 5))
        ->delete(route('teamleader.responders.destroy', 63))
        ->assertNotFound();

    $this->assertDatabaseHas('responder_team_members', [
        'id' => 62,
        'team_id' => 12,
    ]);
    expect(DB::table('responder_team_members')->where('id', 62)->value('deleted_at'))->not->toBeNull();
    $this->assertDatabaseHas('responder_team_members', [
        'id' => 63,
        'team_id' => 13,
        'deleted_at' => null,
    ]);
});

test('team leaders manage members separately from advisory publishing', function () {
    DB::table('responder_teams')->insert([
        ['id' => 12, 'name' => 'North Response Team', 'is_active' => true],
        ['id' => 13, 'name' => 'South Response Team', 'is_active' => true],
    ]);
    insertWorkflowAccount(55, 5, 'Team Leader');
    insertWorkflowAccount(22, 2, 'North Responder');
    insertWorkflowAccount(23, 2, 'South Responder');
    DB::table('responder_team_members')->insert([
        [
            'team_id' => 12,
            'user_id' => 55,
            'full_name' => 'Team Leader',
            'is_team_leader' => true,
        ],
        [
            'team_id' => 12,
            'user_id' => 22,
            'full_name' => 'North Responder',
            'is_team_leader' => false,
        ],
        [
            'team_id' => 13,
            'user_id' => 23,
            'full_name' => 'South Responder',
            'is_team_leader' => false,
        ],
    ]);

    $this->actingAs(workflowUser(55, 5))
        ->get(route('teamleader.advisories'))
        ->assertOk()
        ->assertSee('Official advisories')
        ->assertDontSee('Manage responders')
        ->assertDontSee('Publish an advisory');

    $this->actingAs(workflowUser(55, 5))
        ->get(route('teamleader.team'))
        ->assertOk()
        ->assertSee('Manage team members')
        ->assertSee('North Responder')
        ->assertSee('Add an active responder');

    expect(Route::has('teamleader.advisories.store'))->toBeFalse();
});

test('team leaders cannot access administrator advisory management', function () {
    $this->actingAs(workflowUser(55, 5))
        ->get(route('admin.advisories'))
        ->assertForbidden();
});
