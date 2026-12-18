<?php

use App\Mail\EmailVerificationCode;
use App\Mail\UserApplicationRejected;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function createUserRejectionTestTables(): void
{
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('responder_team_members');
    Schema::dropIfExists('responder_teams');
    Schema::dropIfExists('audit_logs');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->unsignedTinyInteger('role_id');
        $table->unsignedTinyInteger('superadmin_role_slot')
            ->nullable()
            ->virtualAs('CASE WHEN role_id = 4 THEN 1 ELSE NULL END');
        $table->unique('superadmin_role_slot', 'users_superadmin_role_slot_unique');
        $table->string('name');
        $table->string('email')->unique();
        $table->string('phone')->nullable()->unique();
        $table->date('birthday')->nullable();
        $table->unsignedTinyInteger('age')->nullable();
        $table->text('address')->nullable();
        $table->string('barangay', 100)->nullable();
        $table->string('sitio')->nullable();
        $table->boolean('email_opt_in')->default(false);
        $table->string('password_hash');
        $table->string('status');
        $table->string('application_status')->nullable();
        $table->string('preferred_language')->default('en');
        $table->timestamp('email_verified_at')->nullable();
        $table->text('admin_note')->nullable();
        $table->string('national_id_path')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->unsignedBigInteger('reviewed_by')->nullable();
        $table->timestamp('reviewed_at')->nullable();
        $table->timestamp('deleted_at')->nullable();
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

    Schema::create('audit_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('actor_id')->nullable();
        $table->string('action');
        $table->string('entity_type');
        $table->unsignedBigInteger('entity_id')->nullable();
        $table->json('old_values')->nullable();
        $table->json('new_values')->nullable();
        $table->string('ip_address', 45)->nullable();
        $table->string('user_agent', 500)->nullable();
        $table->dateTime('created_at');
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
}

function userRejectionTestActor(int $id, int $roleId): User
{
    $user = new User([
        'name' => 'Rejection Test Actor',
        'email' => "rejection-actor-{$id}@example.test",
        'role_id' => $roleId,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $user->id = $id;

    return $user;
}

function insertPendingRejectionTestUser(int $id, string $status = 'pending'): void
{
    DB::table('users')->insert([
        'id' => $id,
        'role_id' => 1,
        'name' => 'Pending Citizen',
        'email' => "rejection-target-{$id}@example.test",
        'phone' => '09171234567',
        'password_hash' => 'not-used-in-this-test',
        'status' => $status,
        'application_status' => $status === 'pending' ? 'pending' : 'approved',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for user rejection tests.');
    }

    createUserRejectionTestTables();
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('responder_team_members');
        Schema::dropIfExists('responder_teams');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
    }
});

it('groups approved pending rejected and archived accounts in user management', function () {
    Schema::table('users', function (Blueprint $table): void {
        $table->timestamp('last_login_at')->nullable();
    });
    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
    });
    DB::table('roles')->insert(['id' => 1, 'name' => 'Citizen']);

    $accounts = [
        ['id' => 21, 'name' => 'Approved Citizen', 'email' => 'approved@example.test', 'status' => 'active', 'application_status' => 'approved', 'deleted_at' => null],
        ['id' => 22, 'name' => 'Pending Citizen', 'email' => 'pending@example.test', 'status' => 'pending', 'application_status' => 'pending', 'deleted_at' => null],
        ['id' => 23, 'name' => 'Suspended Citizen', 'email' => 'suspended@example.test', 'status' => 'suspended', 'application_status' => 'approved', 'deleted_at' => null],
        ['id' => 24, 'name' => 'Rejected Citizen', 'email' => 'rejected@example.test', 'status' => 'suspended', 'application_status' => 'rejected', 'deleted_at' => null],
        ['id' => 25, 'name' => 'Archived Citizen', 'email' => 'archived@example.test', 'status' => 'suspended', 'application_status' => 'archived', 'deleted_at' => now()],
        ['id' => 26, 'name' => 'Deleted Active Citizen', 'email' => 'deleted-active@example.test', 'status' => 'active', 'application_status' => 'approved', 'deleted_at' => now()],
    ];
    foreach ($accounts as $account) {
        DB::table('users')->insert($account + [
            'role_id' => 1,
            'phone' => null,
            'password_hash' => 'not-used-in-this-test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->actingAs(userRejectionTestActor(8, 4))
        ->get(route('superadmin.users'))
        ->assertOk()
        ->assertSeeInOrder(['Approved accounts', 'Pending', 'Rejected', 'Archived'])
        ->assertSee('data-account-filter="approved"', false)
        ->assertSee('data-account-filter="pending"', false)
        ->assertSee('data-account-filter="rejected"', false)
        ->assertSee('data-account-filter="archived"', false)
        ->assertSee('data-account-group="approved"', false)
        ->assertSee('data-account-group="pending"', false)
        ->assertSee('data-account-group="rejected"', false)
        ->assertSee('data-account-group="archived"', false)
        ->assertSee('Suspended Citizen')
        ->assertSee('Rejected Citizen')
        ->assertSee('Archived Citizen')
        ->assertDontSee('Deleted Active Citizen');
});

it('shows account notes only for alerta.com email accounts', function () {
    $internalUser = new User([
        'name' => 'Internal Staff',
        'email' => 'staff@ALERTA.COM',
        'role_id' => 3,
        'status' => 'active',
        'admin_note' => 'Internal account note',
    ]);
    $internalUser->id = 22;

    $externalUser = new User([
        'name' => 'External Citizen',
        'email' => 'citizen@alerta.com.evil',
        'role_id' => 1,
        'status' => 'active',
        'admin_note' => 'Private note for external account',
    ]);
    $externalUser->id = 23;

    $this->view('dashboard.superadmin.users', [
        'users' => collect([$internalUser, $externalUser]),
    ])
        ->assertSee('Internal account note')
        ->assertSee('Only visible for @alerta.com accounts')
        ->assertSee(route('users.note.update', 22), false)
        ->assertDontSee('Private note for external account')
        ->assertDontSee(route('users.note.update', 23), false);
});

it('saves trimmed account notes for alerta.com email accounts', function () {
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update(['email' => 'staff@ALERTA.COM']);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->put(route('users.note.update', 22), ['note' => '  Internal follow-up needed  ']);

    $response->assertRedirect(route('superadmin.users'))
        ->assertSessionHas('success', 'Account note saved.');
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'admin_note' => 'Internal follow-up needed',
    ]);
});

it('clears an account note when the note field is submitted empty', function () {
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update([
        'email' => 'staff@alerta.com',
        'admin_note' => 'Previous note',
    ]);

    $this->actingAs(userRejectionTestActor(8, 4))
        ->put(route('users.note.update', 22), ['note' => ''])
        ->assertRedirect();

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'admin_note' => null,
    ]);
});

it('does not save account notes for email addresses outside alerta.com', function () {
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update(['email' => 'staff@alerta.com.evil']);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->put(route('users.note.update', 22), ['note' => 'Should not be saved']);

    $response->assertNotFound();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'admin_note' => null,
    ]);
});

it('requires a superadmin to update account notes', function () {
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update(['email' => 'staff@alerta.com']);

    $response = $this->actingAs(userRejectionTestActor(1, 1))
        ->put(route('users.note.update', 22), ['note' => 'Unauthorized update']);

    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'admin_note' => null,
    ]);
});

it('rejects account notes longer than 1000 characters', function () {
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update(['email' => 'staff@alerta.com']);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->put(route('users.note.update', 22), ['note' => str_repeat('x', 1001)]);

    $response->assertRedirect(route('superadmin.users'))
        ->assertSessionHasErrors([
            'note' => 'The note field must not be greater than 1000 characters.',
        ]);
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'admin_note' => null,
    ]);
});

it('rejects and preserves a pending account, records the reason, and emails the applicant', function () {
    Storage::fake('local');
    Mail::fake();
    $nationalIdPath = 'national-ids/pending-citizen.png';
    Storage::disk('local')->put($nationalIdPath, 'private ID image');
    $reason = 'Registration details could not be verified.';
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update(['national_id_path' => $nationalIdPath]);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->post(route('users.reject', 22), ['reason' => $reason]);

    $response->assertRedirect(route('superadmin.users'))
        ->assertSessionHas('success', 'User application rejected. The applicant was notified by email.');
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'suspended',
        'application_status' => 'rejected',
        'rejection_reason' => $reason,
        'email' => 'rejection-target-22@example.test',
        'phone' => '09171234567',
        'national_id_path' => $nationalIdPath,
        'deleted_at' => null,
    ]);
    Storage::disk('local')->assertExists($nationalIdPath);
    $this->assertDatabaseCount('audit_logs', 1);
    Mail::assertSent(UserApplicationRejected::class, function (UserApplicationRejected $mail) use ($reason): bool {
        return $mail->hasTo('rejection-target-22@example.test')
            && $mail->reason === $reason;
    });
    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => 22,
    ]);
    $rejectionNotification = json_decode(
        DB::table('notifications')->where('notifiable_id', 22)->value('data'),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );
    expect($rejectionNotification)
        ->toMatchArray([
            'event' => 'account_rejected',
            'title_en' => 'Account application not approved',
        ])
        ->and($rejectionNotification['body_en'])
        ->toContain($reason);

    $auditLog = DB::table('audit_logs')->first();
    expect($auditLog->actor_id)->toBe(8)
        ->and(json_decode($auditLog->old_values, true, 512, JSON_THROW_ON_ERROR))
        ->toMatchArray([
            'email' => 'rejection-target-22@example.test',
            'phone' => '09171234567',
        ])
        ->and(json_decode($auditLog->new_values, true, 512, JSON_THROW_ON_ERROR))
        ->toMatchArray([
            'application_status' => 'rejected',
            'reason' => $reason,
        ]);

    $this->from(route('register'))
        ->post(route('register'), [
            'name' => 'Citizen Test',
            'email' => 'rejection-target-22@example.test',
            'address' => '12 Riverside Road, Sitio Mabuhay',
            'barangay' => 'Bucayao',
            'phone' => '09171234567',
            'national_id' => UploadedFile::fake()->image('national-id.png'),
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register'))
        ->assertSessionHasErrors(['email', 'phone']);

    $this->assertDatabaseCount('users', 1);
});

it('requires a rejection reason and leaves the account pending', function () {
    insertPendingRejectionTestUser(22);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->post(route('users.reject', 22), ['reason' => '']);

    $response->assertRedirect(route('superadmin.users'))
        ->assertSessionHasErrors('reason');
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'pending',
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

it('approves a pending application and records the reviewer', function () {
    insertPendingRejectionTestUser(22);

    $this->actingAs(userRejectionTestActor(8, 4))
        ->post(route('users.approve', 22))
        ->assertRedirect()
        ->assertSessionHas('success', 'User account has been approved and activated.');

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'active',
        'application_status' => 'approved',
        'reviewed_by' => 8,
    ]);
});

it('does not reject accounts that are no longer pending', function () {
    insertPendingRejectionTestUser(22, 'active');

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->post(route('users.reject', 22), ['reason' => 'Not pending anymore.']);

    $response->assertNotFound();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'active',
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

it('archives suspended accounts and allows their contact information to be reused', function () {
    Storage::fake('local');
    Mail::fake();
    $nationalIdPath = 'national-ids/suspended-citizen.png';
    Storage::disk('local')->put($nationalIdPath, 'private ID image');
    $email = 'archived-citizen@gmail.com';
    insertPendingRejectionTestUser(22, 'suspended');
    DB::table('users')->where('id', 22)->update([
        'email' => $email,
        'national_id_path' => $nationalIdPath,
    ]);

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->delete(route('users.destroy', 22));

    $response->assertRedirect(route('superadmin.users'))
        ->assertSessionHas('success', 'Suspended account has been archived and preserved.');
    expect(User::withTrashed()->findOrFail(22)->trashed())->toBeFalse();
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => 8,
        'action' => 'Archived suspended user account',
        'entity_type' => 'Account',
        'entity_id' => 22,
    ]);
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'application_status' => 'archived',
        'email' => 'archived-account-22@invalid.invalid',
        'phone' => null,
        'national_id_path' => $nationalIdPath,
    ]);
    Storage::disk('local')->assertExists($nationalIdPath);

    $auditLog = DB::table('audit_logs')->first();
    expect(json_decode($auditLog->old_values, true, 512, JSON_THROW_ON_ERROR))
        ->toMatchArray([
            'status' => 'suspended',
            'email' => $email,
            'phone' => '09171234567',
        ]);

    $this->from(route('register'))
        ->post(route('register'), [
            'name' => 'Replacement Citizen',
            'email' => $email,
            'birthday' => '1990-01-01',
            'address' => '12 Riverside Road, Sitio Mabuhay',
            'barangay' => 'Bucayao',
            'phone' => '09171234567',
            'national_id' => UploadedFile::fake()->image('national-id.png'),
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'))
        ->assertSessionHas('email_verification_email', $email);

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'email' => 'archived-account-22@invalid.invalid',
        'phone' => null,
        'status' => 'suspended',
        'application_status' => 'archived',
    ]);
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'phone' => '09171234567',
        'status' => 'pending',
        'application_status' => 'pending',
    ]);
});

it('archives suspended accounts through the account management archive route', function () {
    insertPendingRejectionTestUser(22, 'suspended');

    $this->actingAs(userRejectionTestActor(8, 4))
        ->from(route('superadmin.users'))
        ->post(route('users.archive', 22))
        ->assertRedirect(route('superadmin.users'))
        ->assertSessionHas('success', 'Suspended account has been archived and preserved.');

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'suspended',
        'application_status' => 'archived',
        'deleted_at' => null,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => 8,
        'action' => 'Archived suspended user account',
        'entity_type' => 'Account',
        'entity_id' => 22,
    ]);
});

it('does not render a permanent-delete action for archived accounts', function () {
    $user = new User([
        'name' => 'Archived Citizen',
        'email' => 'archived@example.test',
        'role_id' => 1,
        'status' => 'suspended',
        'application_status' => 'archived',
        'deleted_at' => now(),
    ]);
    $user->id = 22;

    $this->view('dashboard.superadmin.users', ['users' => collect([$user])])
        ->assertSee('Status: Archived')
        ->assertDontSee('Delete permanently')
        ->assertDontSee('name="role_id"', false);
});

it('releases contact fields from already soft-deleted accounts', function () {
    insertPendingRejectionTestUser(22, 'suspended');
    DB::table('users')->where('id', 22)->update(['deleted_at' => now()]);

    $migration = require database_path('migrations/2026_12_05_015833_release_contacts_from_soft_deleted_users.php');
    $migration->up();

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'email' => 'deleted-account-22@invalid.invalid',
        'phone' => null,
    ]);
});

it('releases contact fields from accounts archived before this change', function () {
    insertPendingRejectionTestUser(22, 'suspended');
    DB::table('users')->where('id', 22)->update(['application_status' => 'archived']);
    DB::table('audit_logs')->insert([
        'actor_id' => 8,
        'action' => 'Archived suspended user account',
        'entity_type' => 'Account',
        'entity_id' => 22,
        'old_values' => json_encode([
            'status' => 'suspended',
            'application_status' => 'approved',
        ], JSON_THROW_ON_ERROR),
        'new_values' => json_encode(['application_status' => 'archived'], JSON_THROW_ON_ERROR),
        'created_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_17_000000_release_contacts_from_archived_users.php');
    $migration->up();

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'email' => 'archived-account-22@invalid.invalid',
        'phone' => null,
        'application_status' => 'archived',
    ]);
    $auditLog = DB::table('audit_logs')->first();
    expect(json_decode($auditLog->old_values, true, 512, JSON_THROW_ON_ERROR))
        ->toMatchArray([
            'email' => 'rejection-target-22@example.test',
            'phone' => '09171234567',
        ]);
});

it('does not delete an account unless it is suspended', function () {
    insertPendingRejectionTestUser(22, 'active');

    $response = $this->actingAs(userRejectionTestActor(8, 4))
        ->delete(route('users.destroy', 22));

    $response->assertNotFound();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'active',
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

it('allows a superadmin to assign the team leader role', function () {
    insertPendingRejectionTestUser(22);

    $superadmin = userRejectionTestActor(8, 4);

    $this->actingAs($superadmin)
        ->from(route('superadmin.users'))
        ->post(route('users.updateRole', 22), ['role_id' => 5])
        ->assertRedirect(route('superadmin.users'))
        ->assertSessionHas('success', 'User role updated successfully.');

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'role_id' => 5,
    ]);
    $this->assertDatabaseHas('responder_teams', [
        'name' => 'Pending Citizen',
        'contact_number' => '09171234567',
        'is_active' => true,
    ]);

    $teamId = DB::table('responder_teams')->value('id');
    $this->assertDatabaseHas('responder_team_members', [
        'team_id' => $teamId,
        'user_id' => 22,
        'full_name' => 'Pending Citizen',
        'position_title' => 'Team Leader',
        'contact_number' => '09171234567',
        'is_team_leader' => true,
    ]);

    $this->actingAs($superadmin)
        ->post(route('users.updateRole', 22), ['role_id' => 5])
        ->assertRedirect(route('superadmin.users'));

    $this->assertDatabaseCount('responder_teams', 1);
    $this->assertDatabaseCount('responder_team_members', 1);
});

it('does not create a response team when assigning another role', function () {
    insertPendingRejectionTestUser(22);

    $this->actingAs(userRejectionTestActor(8, 4))
        ->post(route('users.updateRole', 22), ['role_id' => 2])
        ->assertRedirect();

    $this->assertDatabaseHas('users', [
        'id' => 22,
        'role_id' => 2,
    ]);
    $this->assertDatabaseCount('responder_teams', 0);
    $this->assertDatabaseCount('responder_team_members', 0);
});

it('transfers the unique Superadmin role instead of creating a second Superadmin', function () {
    DB::table('users')->insert([
        'id' => 8,
        'role_id' => 4,
        'name' => 'Current Superadmin',
        'email' => 'current-superadmin@example.test',
        'password_hash' => 'not-used-in-this-test',
        'status' => 'active',
        'application_status' => 'approved',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    insertPendingRejectionTestUser(22);
    DB::table('users')->where('id', 22)->update([
        'status' => 'active',
        'application_status' => 'approved',
    ]);

    $this->actingAs(userRejectionTestActor(8, 4))
        ->post(route('users.updateRole', 22), ['role_id' => 4])
        ->assertRedirect()
        ->assertSessionHas('success', 'User role updated successfully.');

    $this->assertDatabaseHas('users', ['id' => 8, 'role_id' => 3]);
    $this->assertDatabaseHas('users', ['id' => 22, 'role_id' => 4]);
    $this->assertDatabaseCount('users', 2);
});

it('rejects a second Superadmin assignment at the database level', function () {
    DB::table('users')->insert([
        'id' => 8,
        'role_id' => 4,
        'name' => 'Current Superadmin',
        'email' => 'current-superadmin@example.test',
        'password_hash' => 'not-used-in-this-test',
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('users')->insert([
        'id' => 22,
        'role_id' => 4,
        'name' => 'Second Superadmin',
        'email' => 'second-superadmin@example.test',
        'password_hash' => 'not-used-in-this-test',
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('refuses to deactivate the unique Superadmin account', function () {
    DB::table('users')->insert([
        'id' => 8,
        'role_id' => 4,
        'name' => 'Current Superadmin',
        'email' => 'current-superadmin@example.test',
        'password_hash' => 'not-used-in-this-test',
        'status' => 'active',
        'application_status' => 'approved',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(userRejectionTestActor(8, 4))
        ->post(route('users.deactivate', 8))
        ->assertUnprocessable();

    $this->assertDatabaseHas('users', [
        'id' => 8,
        'role_id' => 4,
        'status' => 'active',
    ]);
});

it('forbids a citizen from deleting a suspended account', function () {
    insertPendingRejectionTestUser(22, 'suspended');

    $response = $this->actingAs(userRejectionTestActor(1, 1))
        ->delete(route('users.destroy', 22));

    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'suspended',
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});

it('shows an in-site delete confirmation for suspended accounts', function () {
    $user = new User([
        'name' => 'Suspended Citizen',
        'email' => 'suspended@example.test',
        'role_id' => 1,
        'status' => 'suspended',
    ]);
    $user->id = 22;

    $this->view('dashboard.superadmin.users', ['users' => collect([$user])])
        ->assertSee('Status: Suspended')
        ->assertSee('value="5"', false)
        ->assertSee('>Team Leader</option>', false)
        ->assertSee('Archive account')
        ->assertSee(route('users.destroy', 22), false)
        ->assertSee('data-site-confirm="Archive this suspended account? Its application record, contact details, and ID will be preserved."', false)
        ->assertSee('data-site-confirm="Reject this application? It will be preserved in the Rejected tab."', false);
});

it('forbids a citizen from rejecting a pending account', function () {
    insertPendingRejectionTestUser(22);

    $response = $this->actingAs(userRejectionTestActor(1, 1))
        ->post(route('users.reject', 22), ['reason' => 'Not authorized.']);

    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => 22,
        'status' => 'pending',
    ]);
    $this->assertDatabaseCount('audit_logs', 0);
});
