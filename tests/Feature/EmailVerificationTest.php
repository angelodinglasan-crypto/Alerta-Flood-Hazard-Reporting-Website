<?php

use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Exception\RfcComplianceException;

function createEmailVerificationUsersTable(): void
{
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
        $table->string('phone')->nullable();
        $table->text('address')->nullable();
        $table->string('barangay', 100)->nullable();
        $table->string('password_hash');
        $table->string('preferred_language')->default('en');
        $table->string('status');
        $table->string('application_status')->nullable();
        $table->string('national_id_path')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->unsignedBigInteger('reviewed_by')->nullable();
        $table->timestamp('reviewed_at')->nullable();
        $table->timestamp('email_verified_at')->nullable();
        $table->timestamp('deleted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('audit_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('actor_id')->nullable();
        $table->string('action');
        $table->string('entity_type');
        $table->unsignedBigInteger('entity_id')->nullable();
        $table->timestamp('created_at')->nullable();
    });
}

function registrationPayload(string $email): array
{
    return [
        'name' => 'Citizen Test',
        'email' => $email,
        'address' => '12 Riverside Road, Sitio Mabuhay',
        'barangay' => 'Bucayao',
        'phone' => '09171234567',
        'national_id' => UploadedFile::fake()->image('national-id.png'),
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];
}

beforeEach(function (): void {
    if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $this->markTestSkipped('The PDO SQLite extension is required for email verification tests.');
    }

    createEmailVerificationUsersTable();
    Storage::fake('local');
});

afterEach(function (): void {
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('users');
        Cache::flush();
    }
});

it('sends an OTP to Gmail accounts and keeps them pending', function () {
    Mail::fake();

    $response = $this->post(route('register'), registrationPayload('new-citizen@gmail.com'));

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHas('email_verification_email', 'new-citizen@gmail.com');
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Verify your email')
        ->assertSee('new-citizen@gmail.com');
    $this->assertDatabaseHas('users', [
        'email' => 'new-citizen@gmail.com',
        'status' => 'pending',
        'email_verified_at' => null,
    ]);

    Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail): bool {
        return $mail->hasTo('new-citizen@gmail.com')
            && strlen($mail->code) === 6
            && ctype_digit($mail->code);
    });
});

it('uses the selected Filipino language for registration verification email', function () {
    Mail::fake();

    $this->get(route('register', ['lang' => 'fil']))
        ->assertOk();

    $this->post(route('register'), registrationPayload('filipino-citizen@gmail.com'))
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseHas('users', [
        'email' => 'filipino-citizen@gmail.com',
        'preferred_language' => 'fil',
    ]);

    Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail): bool {
        return $mail->envelope()->subject === 'Ang iyong ALERTA email verification code'
            && str_contains($mail->render(), 'Gamitin ang code na ito upang beripikahin ang iyong email address para sa ALERTA:');
    });
});

it('skips OTP for alerta.com addresses and submits them for Superadmin approval', function () {
    Mail::fake();
    $email = 'staff@ALERTA.COM';

    $response = $this->post(route('register'), registrationPayload($email));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Your account has been submitted for Superadmin approval.');
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'status' => 'pending',
    ]);
    expect(User::where('email', $email)->value('email_verified_at'))->not->toBeNull();
    Mail::assertSentTimes(EmailVerificationCode::class, 0);
});

it('blocks verified pending accounts from signing in until Superadmin approval', function () {
    Mail::fake();
    $email = 'pending-citizen@gmail.com';

    $this->post(route('register'), registrationPayload($email));
    $code = Mail::sent(EmailVerificationCode::class)->first()->code;
    $this->post(route('verification.verify'), ['code' => $code])
        ->assertRedirect(route('login'));

    $response = $this->post(route('login'), [
        'email' => $email,
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Your account is awaiting Superadmin approval.']);
    $this->assertGuest();

    User::where('email', $email)->update(['status' => 'active']);

    $this->post(route('login'), [
        'email' => $email,
        'password' => 'password123',
    ])->assertRedirect(route('citizen.dashboard'));

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'Logged in to the system',
        'entity_type' => 'Account',
    ]);
});

it('redirects each approved role to its own dashboard after login', function () {
    $roleDashboards = [
        1 => 'citizen.dashboard',
        2 => 'responder.dashboard',
        3 => 'admin.dashboard',
        4 => 'superadmin.dashboard',
        5 => 'teamleader.dashboard',
    ];

    foreach ($roleDashboards as $roleId => $dashboardRoute) {
        $user = User::create([
            'name' => "Role {$roleId} User",
            'email' => "role-{$roleId}@example.test",
            'password_hash' => Hash::make('password123'),
            'role_id' => $roleId,
            'status' => 'active',
            'application_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route($dashboardRoute));

        $this->assertAuthenticatedAs($user);
    }

    $this->assertDatabaseCount('audit_logs', 5);
});

it('does not send an OTP to suspended accounts', function () {
    Mail::fake();
    $user = User::create([
        'name' => 'Suspended Citizen',
        'email' => 'suspended@example.test',
        'password_hash' => Hash::make('password123'),
        'role_id' => 1,
        'status' => 'suspended',
    ]);

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'email' => 'Your account is not active. Please contact the Superadmin.',
        ]);
    $this->assertGuest();
    Mail::assertSentTimes(EmailVerificationCode::class, 0);
});

it('shows the OTP prompt when email delivery fails during registration', function () {
    $email = 'delivery-failed@example.test';
    Mail::expects('to')
        ->once()
        ->with($email)
        ->andThrow(new TransportException('SMTP unavailable'));

    $response = $this->post(route('register'), registrationPayload($email));

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHas('email_verification_email', $email)
        ->assertSessionHasErrors('email');
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($email)
        ->assertSee('We could not send the verification code right now.');
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'status' => 'pending',
        'email_verified_at' => null,
    ]);
});

it('explains an invalid sender address after registration', function () {
    $email = 'invalid-sender@example.test';
    Mail::expects('to')
        ->once()
        ->with($email)
        ->andThrow(new RfcComplianceException('Invalid sender address'));

    $response = $this->post(route('register'), registrationPayload($email));

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHas('email_verification_email', $email)
        ->assertSessionHasErrors('email');
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($email)
        ->assertSee('The site email sender is not configured correctly.');
});

it('shows an error when email delivery fails during code resend', function () {
    $email = 'resend-failed@example.test';
    User::create([
        'name' => 'Unverified Citizen',
        'email' => $email,
        'password_hash' => Hash::make('password123'),
        'role_id' => 1,
        'status' => 'pending',
    ]);
    $this->withSession(['email_verification_email' => $email]);
    Mail::expects('to')
        ->once()
        ->with($email)
        ->andThrow(new TransportException('SMTP unavailable'));

    $response = $this->from(route('verification.notice'))
        ->post(route('verification.resend'));

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors('email');
});

it('verifies a valid OTP without bypassing Superadmin approval', function () {
    Mail::fake();
    $email = 'verify-citizen@example.test';

    $this->post(route('register'), registrationPayload($email));

    $code = Mail::sent(EmailVerificationCode::class)->first()->code;
    $response = $this->post(route('verification.verify'), ['code' => $code]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Email verified. Your account is waiting for Superadmin approval.');
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'status' => 'pending',
    ]);
    expect(User::where('email', $email)->value('email_verified_at'))->not->toBeNull();
});

it('can resend a code and verify with the newly sent OTP', function () {
    Mail::fake();
    $email = 'resent-code@example.test';

    $this->post(route('register'), registrationPayload($email));
    $this->post(route('verification.resend'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('success', 'A new verification code has been sent to your email address.');

    Mail::assertSentTimes(EmailVerificationCode::class, 2);
    $code = Mail::sent(EmailVerificationCode::class)->last()->code;

    $response = $this->post(route('verification.verify'), ['code' => $code]);

    $response->assertRedirect(route('login'));
    expect(User::where('email', $email)->value('email_verified_at'))->not->toBeNull();
});

it('rejects an incorrect OTP without verifying the account', function () {
    Mail::fake();
    $email = 'wrong-code@example.test';

    $this->post(route('register'), registrationPayload($email));

    $validCode = Mail::sent(EmailVerificationCode::class)->first()->code;
    $wrongCode = ($validCode[0] === '0' ? '1' : '0').substr($validCode, 1);
    $response = $this->post(route('verification.verify'), ['code' => $wrongCode]);

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors(['code' => 'The code is invalid or has expired.']);
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'email_verified_at' => null,
    ]);
});

it('returns malformed OTP submissions to the verification page', function () {
    Mail::fake();
    $email = 'malformed-code@example.test';

    $this->post(route('register'), registrationPayload($email));

    $this->post(route('verification.verify'), ['code' => '123'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors('code');
});

it('blocks OTP guesses after five incorrect submissions', function () {
    Mail::fake();
    $email = 'rate-limited@example.test';

    $this->post(route('register'), registrationPayload($email));

    $validCode = Mail::sent(EmailVerificationCode::class)->first()->code;
    $wrongCode = ($validCode[0] === '0' ? '1' : '0').substr($validCode, 1);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('verification.verify'), ['code' => $wrongCode]);
    }

    $response = $this->post(route('verification.verify'), ['code' => $validCode]);

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors(['code' => 'Too many incorrect codes. Request a new code and try again.']);
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'email_verified_at' => null,
    ]);
});

it('requires email verification before a citizen can sign in', function () {
    $user = User::create([
        'name' => 'Unverified Citizen',
        'email' => 'unverified@example.test',
        'password_hash' => Hash::make('password123'),
        'role_id' => 1,
        'status' => 'active',
    ]);

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHas('email_verification_email', $user->email);
    $this->assertGuest();
});

it('expires an OTP after ten minutes', function () {
    Mail::fake();
    $email = 'expired-code@example.test';

    $this->post(route('register'), registrationPayload($email));
    $code = Mail::sent(EmailVerificationCode::class)->first()->code;
    $this->travel(11)->minutes();

    $response = $this->post(route('verification.verify'), ['code' => $code]);

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors(['code' => 'The code is invalid or has expired.']);
    $this->assertDatabaseHas('users', [
        'email' => $email,
        'email_verified_at' => null,
    ]);
});
