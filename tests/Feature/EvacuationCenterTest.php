<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function evacuationCenterTestUser(int $id, int $roleId): User
{
    $user = new User([
        'name' => 'Evacuation Test User',
        'email' => "evacuation{$id}@example.test",
        'role_id' => $roleId,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $user->id = $id;

    return $user;
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for evacuation center tests.');
    }

    Schema::create('evacuation_sites', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('name');
        $table->string('address')->nullable();
        $table->string('type');
        $table->decimal('latitude', 10, 7);
        $table->decimal('longitude', 10, 7);
        $table->unsignedSmallInteger('capacity');
        $table->unsignedSmallInteger('current_occupancy')->default(0);
        $table->string('status');
        $table->timestamps();
        $table->dateTime('deleted_at')->nullable();
    });
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('evacuation_sites');
    }
});

test('citizens can view evacuation center pins without management controls', function () {
    DB::table('evacuation_sites')->insert([
        'id' => 1,
        'name' => 'Bucayao Elementary School',
        'address' => 'Purok 2',
        'type' => 'school',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'capacity' => 500,
        'current_occupancy' => 24,
        'status' => 'open',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs(evacuationCenterTestUser(1, 1))
        ->get(route('evacuation.index'));

    $response->assertOk()
        ->assertSee('Bucayao Elementary School')
        ->assertSee('L.marker([center.latitude, center.longitude]', false)
        ->assertSee('View-only map')
        ->assertSee('Your location and the destination are shared with OSRM', false)
        ->assertSee('Get directions from my location', false)
        ->assertSee('router.project-osrm.org/route/v1/driving', false)
        ->assertSee('Driving directions', false)
        ->assertSee('steps=true', false)
        ->assertDontSee('admin.evacuation.store')
        ->assertDontSee('Add Evacuation Center')
        ->assertDontSee('name="capacity"', false);
});

test('admin evacuation map uses the report map boundary and matching center', function () {
    $response = $this->actingAs(evacuationCenterTestUser(3, 3))
        ->get(route('admin.evacuation'));

    $response->assertOk()
        ->assertSee('setView([13.3800, 121.1900], 13)', false)
        ->assertSee('window.addCalapanBoundary(map)', false)
        ->assertSee('window.isCalapanLand(event.latlng, boundary)', false)
        ->assertSee('Click land inside Calapan City to place the pin.');
});

test('admin cannot save an evacuation center outside Calapan City', function () {
    $response = $this->actingAs(evacuationCenterTestUser(3, 3))
        ->from(route('admin.evacuation'))
        ->post(route('admin.evacuation.store'), [
            'name' => 'Out-of-city shelter',
            'type' => 'school',
            'address' => 'Outside Calapan',
            'capacity' => 100,
            'latitude' => 13.55,
            'longitude' => 121.18,
        ]);

    $response->assertRedirect(route('admin.evacuation'))
        ->assertSessionHasErrors([
            'latitude' => 'The evacuation center must be located on land inside Calapan City.',
        ]);
    $this->assertDatabaseCount('evacuation_sites', 0);
});

test('citizen cannot submit evacuation center changes', function () {
    $response = $this->actingAs(evacuationCenterTestUser(1, 1))
        ->post(route('admin.evacuation.store'), []);

    $response->assertForbidden();
    $this->assertDatabaseCount('evacuation_sites', 0);
});
