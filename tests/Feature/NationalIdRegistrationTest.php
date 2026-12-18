<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function createNationalIdRegistrationTestTables(): void
{
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->unsignedTinyInteger('role_id');
        $table->string('name', 150);
        $table->string('email')->unique();
        $table->string('phone', 20)->nullable()->unique();
        $table->text('address')->nullable();
        $table->string('barangay', 100)->nullable();
        $table->string('password_hash');
        $table->string('status')->default('pending');
        $table->string('application_status')->nullable();
        $table->string('preferred_language')->default('en');
        $table->timestamp('email_verified_at')->nullable();
        $table->string('national_id_path')->nullable();
        $table->text('admin_note')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->unsignedBigInteger('reviewed_by')->nullable();
        $table->timestamp('reviewed_at')->nullable();
        $table->timestamp('deleted_at')->nullable();
        $table->timestamps();
    });
}

function nationalIdTestSuperadmin(): User
{
    $superadmin = new User([
        'name' => 'National ID Reviewer',
        'email' => 'reviewer@alerta.com',
        'role_id' => 4,
        'status' => 'active',
    ]);
    $superadmin->id = 90;

    return $superadmin;
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for national ID registration tests.');
    }

    createNationalIdRegistrationTestTables();
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('users');
    }
});

it('requires a contact number and valid ID and stores the complete registration address', function () {
    Storage::fake('local');
    $registration = [
        'name' => 'Test Citizen',
        'email' => 'citizen@alerta.com',
        'address' => '12 Riverside Road, Sitio Mabuhay',
        'barangay' => 'Bucayao',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $this->from(route('register'))
        ->post(route('register'), $registration)
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['phone', 'national_id']);

    $this->post(route('register'), $registration + [
        'phone' => '09171234567',
        'national_id' => UploadedFile::fake()->image('national-id.png'),
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'email' => 'citizen@alerta.com',
        'phone' => '09171234567',
        'address' => '12 Riverside Road, Sitio Mabuhay',
        'barangay' => 'Bucayao',
        'application_status' => 'pending',
    ]);
    Storage::disk('local')->assertExists(DB::table('users')->where('email', 'citizen@alerta.com')->value('national_id_path'));
});

it('stores an uploaded national ID privately and serves it to superadmins only', function () {
    Storage::fake('local');

    $this->post(route('register'), [
        'name' => 'Test Citizen',
        'email' => 'citizen@alerta.com',
        'phone' => '09171234567',
        'address' => '12 Riverside Road, Sitio Mabuhay',
        'barangay' => 'Bucayao',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'national_id' => UploadedFile::fake()->image('national-id.png'),
    ])->assertRedirect(route('login'));

    $user = DB::table('users')->where('email', 'citizen@alerta.com')->first();

    expect(str_starts_with($user->national_id_path, 'national-ids/'))->toBeTrue();
    Storage::disk('local')->assertExists($user->national_id_path);

    $this->actingAs(nationalIdTestSuperadmin())
        ->get(route('users.national-id', $user->id))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('forbids non-superadmins from viewing a national ID', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('national-id.jpg')->store('national-ids', 'local');
    $userId = DB::table('users')->insertGetId([
        'role_id' => 1,
        'name' => 'Test Citizen',
        'email' => 'citizen@example.test',
        'phone' => '09171234567',
        'password_hash' => 'not-used-in-this-test',
        'national_id_path' => $path,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $responder = new User([
        'name' => 'Responder',
        'email' => 'responder@example.test',
        'role_id' => 2,
    ]);
    $responder->id = 91;

    $this->actingAs($responder)
        ->get(route('users.national-id', $userId))
        ->assertForbidden();
});

it('shows uploaded national IDs in Superadmin user management without claiming verification', function () {
    $user = new User([
        'name' => 'Test Citizen',
        'email' => 'citizen@example.test',
        'phone' => '09171234567',
        'role_id' => 1,
        'status' => 'active',
        'national_id_path' => 'national-ids/example.png',
    ]);
    $user->id = 92;

    $this->view('dashboard.superadmin.users', ['users' => collect([$user])])
        ->assertSee(route('users.national-id', $user->id), false)
        ->assertSee('Uploaded National ID · Not verified with PhilSys');
});

it('rejects unsupported national ID file formats', function () {
    $this->from(route('register'))
        ->post(route('register'), [
            'name' => 'Test Citizen',
            'email' => 'citizen@alerta.com',
            'phone' => '09171234567',
            'address' => '12 Riverside Road, Sitio Mabuhay',
            'barangay' => 'Bucayao',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'national_id' => UploadedFile::fake()->create('national-id.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['national_id']);

    $this->assertDatabaseMissing('users', ['email' => 'citizen@alerta.com']);
});
