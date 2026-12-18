<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function createResidentVerificationTables(): void
{
    Schema::dropIfExists('barangay_residents');
    Schema::dropIfExists('severity_levels');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->unsignedTinyInteger('role_id');
        $table->string('name');
        $table->string('email');
        $table->string('password_hash');
        $table->string('status');
        $table->string('application_status')->nullable();
        $table->dateTime('deleted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('barangay_residents', function (Blueprint $table): void {
        $table->id();
        $table->string('full_name', 150);
        $table->string('normalized_name', 160);
        $table->string('sitio', 100)->nullable();
        $table->string('contact_number', 20)->nullable();
        $table->string('normalized_contact', 20)->nullable();
        $table->string('source_file', 255)->nullable();
        $table->unsignedBigInteger('imported_by')->nullable();
        $table->timestamps();
        $table->unique(['normalized_name', 'normalized_contact']);
    });

    Schema::create('incident_reports', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('hazard_type_id');
        $table->unsignedBigInteger('severity_id');
        $table->unsignedTinyInteger('submitted_severity_id')->nullable();
        $table->unsignedTinyInteger('recommended_danger_level_id')->nullable();
        $table->unsignedTinyInteger('danger_level_id')->nullable();
        $table->json('survey_responses')->nullable();
        $table->unsignedInteger('affected_individuals')->default(0);
        $table->boolean('medical_assistance_required')->default(false);
        $table->boolean('evacuation_required')->default(false);
        $table->text('description');
        $table->decimal('latitude', 10, 7);
        $table->decimal('longitude', 10, 7);
        $table->string('landmark');
        $table->unsignedBigInteger('purok_id')->nullable();
        $table->unsignedBigInteger('current_status_id');
        $table->string('source');
        $table->string('location_method');
        $table->dateTime('reported_at');
        $table->string('publish_state');
        $table->decimal('credibility_score', 5, 2);
        $table->string('reporter_identity');
        $table->string('reporter_name')->nullable();
        $table->string('reporter_phone')->nullable();
        $table->unsignedBigInteger('barangay_resident_id')->nullable();
        $table->text('location');
        $table->unsignedBigInteger('reporter_id')->nullable();
    });

    Schema::create('severity_levels', function (Blueprint $table): void {
        $table->unsignedTinyInteger('id')->primary();
        $table->string('name_en');
        $table->unsignedTinyInteger('severity_rank');
    });

    Schema::create('report_photos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('report_id');
        $table->string('file_path');
        $table->string('mime_type');
        $table->unsignedBigInteger('file_size_bytes');
        $table->unsignedInteger('sort_order');
        $table->timestamps();
    });
}

function residentVerificationSuperadmin(int $id = 91): User
{
    $superadmin = new User([
        'name' => 'Resident List Admin',
        'email' => 'resident-admin@example.test',
        'role_id' => 4,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $superadmin->id = $id;

    return $superadmin;
}

function seedResidentSeverityLevels(): void
{
    DB::table('severity_levels')->insert([
        ['id' => 1, 'name_en' => 'Low', 'severity_rank' => 1],
        ['id' => 2, 'name_en' => 'Moderate', 'severity_rank' => 2],
        ['id' => 3, 'name_en' => 'High', 'severity_rank' => 3],
        ['id' => 4, 'name_en' => 'Critical', 'severity_rank' => 4],
    ]);
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for resident verification tests.');
    }

    createResidentVerificationTables();
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('report_photos');
        Schema::dropIfExists('incident_reports');
        Schema::dropIfExists('barangay_residents');
        Schema::dropIfExists('severity_levels');
        Schema::dropIfExists('users');
    }
});

it('imports and normalizes residents for account-free report verification', function () {
    $csv = UploadedFile::fake()->createWithContent(
        'bucayao-residents.csv',
        "full_name,sitio,contact_number\nMaria Dela Cruz,Sitio 1,0917-123-4567\n"
    );

    $this->actingAs(residentVerificationSuperadmin())
        ->post(route('superadmin.residents.import'), ['resident_file' => $csv])
        ->assertRedirect()
        ->assertSessionHas('success', '1 resident records imported or updated.');

    $this->assertDatabaseHas('barangay_residents', [
        'full_name' => 'Maria Dela Cruz',
        'normalized_name' => 'maria dela cruz',
        'sitio' => 'Sitio 1',
        'contact_number' => '0917-123-4567',
        'normalized_contact' => '09171234567',
        'source_file' => 'bucayao-residents.csv',
    ]);
    $this->assertDatabaseCount('users', 0);
});

it('refuses resident imports from non-superadmin accounts', function () {
    $citizen = new User([
        'name' => 'Citizen',
        'email' => 'citizen@example.test',
        'role_id' => 1,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $citizen->id = 92;

    $this->actingAs($citizen)
        ->get(route('superadmin.residents'))
        ->assertForbidden();
});

it('does not verify a reporter absent from the resident list or create a user account', function () {
    seedResidentSeverityLevels();

    $this->post(route('report.store'), [
        'identity_type' => 'verified_resident',
        'reporter_name' => 'Unlisted Resident',
        'reporter_phone' => '09170000000',
        'hazard_type_id' => 1,
        'hazard_condition' => 1,
        'affected_individuals' => 0,
        'trapped' => 'no',
        'evacuation' => 'no',
        'medical' => 'no',
        'description' => 'Flooding near the bridge',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
        'photo' => UploadedFile::fake()->image('proof.jpg'),
    ])->assertRedirect()
        ->assertSessionHasErrors([
            'reporter_name' => 'We could not verify this name and contact number against the Barangay Bucayao resident list.',
        ]);

    $this->assertDatabaseCount('users', 0);
});

it('submits a verified resident report without creating a citizen account', function () {
    seedResidentSeverityLevels();
    Storage::fake('local');
    DB::connection()->getPdo()->sqliteCreateFunction(
        'POINT',
        fn (float $longitude, float $latitude): string => "{$longitude},{$latitude}",
        2,
    );
    DB::connection()->getPdo()->sqliteCreateFunction(
        'ST_SRID',
        fn (string $point, int $srid): string => "{$point};{$srid}",
        2,
    );
    $residentId = DB::table('barangay_residents')->insertGetId([
        'full_name' => 'Maria Dela Cruz',
        'normalized_name' => 'maria dela cruz',
        'sitio' => 'Sitio 1',
        'contact_number' => '0917-123-4567',
        'normalized_contact' => '09171234567',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->post(route('report.store'), [
        'identity_type' => 'verified_resident',
        'reporter_name' => ' Maria   Dela Cruz ',
        'reporter_phone' => '0917-123-4567',
        'hazard_type_id' => 1,
        'hazard_condition' => 2,
        'affected_individuals' => 7,
        'trapped' => 'no',
        'evacuation' => 'yes',
        'medical' => 'yes',
        'description' => 'Flooding near the bridge',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
        'photo' => UploadedFile::fake()->image('proof.jpg'),
    ])->assertRedirect(route('map'))
        ->assertSessionHas('success', 'Report submitted! It is now pending official review.');

    $this->assertDatabaseHas('incident_reports', [
        'reporter_identity' => 'verified_resident',
        'reporter_name' => 'Maria   Dela Cruz',
        'reporter_phone' => '0917-123-4567',
        'barangay_resident_id' => $residentId,
        'severity_id' => 3,
        'submitted_severity_id' => 2,
        'recommended_danger_level_id' => 3,
        'danger_level_id' => 3,
        'affected_individuals' => 7,
        'medical_assistance_required' => 1,
        'evacuation_required' => 1,
    ]);
    $surveyResponses = json_decode(
        DB::table('incident_reports')
            ->where('reporter_identity', 'verified_resident')
            ->value('survey_responses'),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );
    expect($surveyResponses['assessment']['score'])->toBe(9);
    expect($surveyResponses['assessment']['severity_rank'])->toBe(3);
    $this->assertDatabaseCount('report_photos', 1);
    $this->assertDatabaseCount('users', 0);
});
