<?php

namespace App\Http\Controllers;

use App\Mail\EmailVerificationCode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\RfcComplianceException;

class AuthController extends Controller
{
    private const REGISTRATION_MAX_ATTEMPTS = 3;

    private const REGISTRATION_WINDOW_SECONDS = 600;

    private const REGISTRATION_RESTRICTION_SECONDS = 300;

    private const EMAIL_DELIVERY_FAILURE = 'We could not send the verification code right now. Please try again.';

    private const EMAIL_SENDER_CONFIGURATION_FAILURE = 'The site email sender is not configured correctly. Please contact the administrator.';

    public const CALAPAN_BARANGAYS = [
        'Balingayan',
        'Balite',
        'Baruyan',
        'Batino',
        'Bayanan I',
        'Bayanan II',
        'Biga',
        'Bondoc',
        'Bucayao',
        'Buhuan',
        'Bulusan',
        'Calero (Pob.)',
        'Camansihan',
        'Camilmil',
        'Canubing I',
        'Canubing II',
        'Comunal',
        'Guinobatan',
        'Gulod',
        'Gutad',
        'Ibaba East (Pob.)',
        'Ibaba West (Pob.)',
        'Ilaya (Pob.)',
        'Lalud',
        'Lazareto',
        'Libis (Pob.)',
        'Lumangbayan',
        'Mahal Na Pangalan',
        'Maidlang',
        'Malad',
        'Malamig',
        'Managpi',
        'Masipit',
        'Nag-Iba I',
        'Nag-Iba II',
        'Navotas',
        'Pachoca',
        'Palhi',
        'Panggalaan',
        'Parang',
        'Patas',
        'Personas',
        'Puting Tubig',
        'Salong',
        'San Antonio',
        'San Vicente Central (Pob.)',
        'San Vicente East (Pob.)',
        'San Vicente North (Pob.)',
        'San Vicente South (Pob.)',
        'San Vicente West (Pob.)',
        'Sapul',
        'Silonay',
        'Sta. Cruz',
        'Sta. Isabel',
        'Sta. Maria Village',
        'Sta. Rita',
        'Sto. Niño',
        'Suqui',
        'Tawagan',
        'Tawiran',
        'Tibag',
        'Wawa',
    ];

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $user = Auth::user();

            if ($user->status === 'suspended') {
                Auth::logout();

                return redirect()->route('login')
                    ->withErrors(['email' => __('Your account is not active. Please contact the Superadmin.')])
                    ->withInput(['email' => $credentials['email']]);
            }

            if ($user->email_verified_at === null) {
                Auth::logout();
                $request->session()->put('email_verification_email', $user->email);

                try {
                    $this->sendEmailVerificationCode($user);
                } catch (TransportExceptionInterface|RfcComplianceException $exception) {
                    $errorMessage = $this->emailDeliveryFailureMessage($exception);

                    return redirect()->route('verification.notice')
                        ->withErrors(['email' => $errorMessage])
                        ->with('email_delivery_error', $errorMessage);
                }

                return redirect()->route('verification.notice')
                    ->with('success', __('We sent a new verification code to your email address.'));
            }

            if ($user->status !== 'active') {
                Auth::logout();

                return redirect()->route('login')
                    ->withErrors(['email' => __('Your account is awaiting Superadmin approval.')])
                    ->withInput(['email' => $credentials['email']]);
            }

            $request->session()->regenerate();

            DB::table('audit_logs')->insert([
                'actor_id' => $user->id,
                'action' => 'Logged in to the system',
                'entity_type' => 'Account',
                'entity_id' => $user->id,
                'created_at' => now(),
            ]);

            switch ($user->role_id) {
                case 5:
                    return redirect()->route('teamleader.dashboard');
                case 4:
                    return redirect()->route('superadmin.dashboard');
                case 3:
                    return redirect()->route('admin.dashboard');
                case 2:
                    return redirect()->route('responder.dashboard');
                default:
                    return redirect()->route('citizen.dashboard');
            }
        }

        return back()->withErrors(['email' => __('The provided credentials do not match our records.')])->onlyInput('email');
    }

    public function showEmailVerification(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('email_verification_email');

        if (! is_string($email)) {
            return redirect()->route('register')
                ->withErrors(['email' => __('Register or sign in to request an email verification code.')]);
        }

        $user = User::where('email', $email)->first();

        if ($user === null) {
            $request->session()->forget('email_verification_email');

            return redirect()->route('register')
                ->withErrors(['email' => __('The account for this email address could not be found.')]);
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget('email_verification_email');

            return redirect()->route('login')->with('success', __('Your email address is already verified.'));
        }

        return view('auth.verify-email', compact('email'));
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $email = $request->session()->get('email_verification_email');
        $user = is_string($email) ? User::where('email', $email)->first() : null;

        if ($user === null) {
            return redirect()->route('register')
                ->withErrors(['email' => __('Register or sign in to request an email verification code.')]);
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget('email_verification_email');

            return redirect()->route('login')->with('success', __('Your email address is already verified.'));
        }

        $validator = Validator::make($request->all(), [
            'code' => ['required', 'digits:6'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('verification.notice')->withErrors($validator);
        }

        $validated = $validator->validated();
        $attemptKey = $this->emailVerificationAttemptKey($user, $request);

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return redirect()->route('verification.notice')->withErrors([
                'code' => __('Too many incorrect codes. Request a new code and try again.'),
            ]);
        }

        $codeHash = Cache::get('email-verification-code:'.$user->id);

        if (! is_string($codeHash) || ! Hash::check($validated['code'], $codeHash)) {
            RateLimiter::hit($attemptKey, 600);

            return redirect()->route('verification.notice')
                ->withErrors(['code' => __('The code is invalid or has expired.')]);
        }

        $user->email_verified_at = now();
        $user->save();

        Cache::forget('email-verification-code:'.$user->id);
        RateLimiter::clear($attemptKey);
        $request->session()->forget('email_verification_email');

        return redirect()->route('login')
            ->with('success', __('Email verified. Your account is waiting for Superadmin approval.'));
    }

    public function resendEmailVerification(Request $request): RedirectResponse
    {
        $email = $request->session()->get('email_verification_email');
        $user = is_string($email) ? User::where('email', $email)->first() : null;

        if ($user === null) {
            return redirect()->route('login')
                ->with('success', __('If the account needs verification, a new code has been sent.'));
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget('email_verification_email');

            return redirect()->route('login')->with('success', __('Your email address is already verified.'));
        }

        RateLimiter::clear($this->emailVerificationAttemptKey($user, $request));

        try {
            $this->sendEmailVerificationCode($user);
        } catch (TransportExceptionInterface|RfcComplianceException $exception) {
            $errorMessage = $this->emailDeliveryFailureMessage($exception);

            return redirect()->route('verification.notice')
                ->withErrors(['email' => $errorMessage])
                ->with('email_delivery_error', $errorMessage);
        }

        return redirect()->route('verification.notice')
            ->with('success', __('A new verification code has been sent to your email address.'));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (RateLimiter::tooManyAttempts($this->registrationRestrictionKey($request), 1)) {
            return redirect()->route('register.restricted');
        }

        return view('auth.signup', [
            'barangays' => self::CALAPAN_BARANGAYS,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $restrictionKey = $this->registrationRestrictionKey($request);

        if (RateLimiter::tooManyAttempts($restrictionKey, 1)) {
            return redirect()->route('register.restricted');
        }

        $attemptKey = $this->registrationAttemptKey($request);

        if (RateLimiter::tooManyAttempts($attemptKey, self::REGISTRATION_MAX_ATTEMPTS)) {
            RateLimiter::hit($restrictionKey, self::REGISTRATION_RESTRICTION_SECONDS);

            return redirect()->route('register.restricted');
        }

        RateLimiter::hit($attemptKey, self::REGISTRATION_WINDOW_SECONDS);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:1000'],
            'birthday' => ['required', 'date', 'before:today'], // Must be a valid date in the past
            'barangay' => ['required', 'string', Rule::in(self::CALAPAN_BARANGAYS)],
            'sitio' => ['nullable', 'string', 'max:100'],
            'email_opt_in' => ['nullable', 'boolean'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()],
            'phone' => ['required', 'digits:11', Rule::unique('users', 'phone')->withoutTrashed()], // STRICT 11 digits
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'national_id' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'birthday.required' => __('Please provide your birthday.'),
            'barangay.in' => __('Choose a barangay from the Calapan City list.'),
            'phone.digits' => __('Your contact number must be exactly 11 digits (e.g., 09171234567).'),
            'national_id.required' => __('Upload a clear photo of a valid government-issued identification document.'),
            'national_id.image' => __('The identification document must be uploaded as an image.'),
            'national_id.mimes' => __('Use a JPG, JPEG, PNG, or WebP image for your identification document.'),
            'national_id.max' => __('The identification image must be 5 MB or smaller.'),
        ]);

        $nationalIdPath = null;
        $nationalIdFile = $request->file('national_id');

        if ($nationalIdFile !== null) {
            $nationalIdPath = $nationalIdFile->store('national-ids', 'local');
            if ($nationalIdPath === false) {
                throw new RuntimeException('Unable to store the uploaded national ID.');
            }
        }

        $emailDomain = strtolower(substr(strrchr($validated['email'], '@') ?: '', 1));
        $requiresEmailVerification = $emailDomain !== 'alerta.com';

        // Calculate age from birthday
        $birthday = Carbon::parse($validated['birthday']);
        $age = $birthday->age;

        $user = User::create([
            'name' => $validated['name'],
            'address' => $validated['address'],
            'birthday' => $validated['birthday'],
            'age' => $age,
            'barangay' => $validated['barangay'],
            'sitio' => filled($validated['sitio'] ?? null) ? trim($validated['sitio']) : null,
            'email_opt_in' => $request->boolean('email_opt_in'),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'national_id_path' => $nationalIdPath,
            'password_hash' => Hash::make($validated['password']),
            'role_id' => 1,
            'status' => 'pending',
            'application_status' => 'pending',
            'preferred_language' => app()->getLocale(),
            'email_verified_at' => $requiresEmailVerification ? null : now(),
        ]);

        if (! $requiresEmailVerification) {
            $request->session()->forget('email_verification_email');

            return redirect()->route('login')
                ->with('success', __('Your account has been submitted for Superadmin approval.'));
        }

        $request->session()->put('email_verification_email', $user->email);

        try {
            $this->sendEmailVerificationCode($user);
        } catch (TransportExceptionInterface|RfcComplianceException $exception) {
            $errorMessage = $this->emailDeliveryFailureMessage($exception);

            return redirect()->route('verification.notice')
                ->withErrors(['email' => $errorMessage])
                ->with('email_delivery_error', $errorMessage);
        }

        return redirect()->route('verification.notice')
            ->with('success', __('We sent a 6-digit verification code to your email address.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            DB::table('audit_logs')->insert([
                'actor_id' => Auth::id(),
                'action' => 'Logged out of the system',
                'entity_type' => 'Account',
                'entity_id' => Auth::id(),
                'created_at' => now(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function sendEmailVerificationCode(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(
            'email-verification-code:'.$user->id,
            Hash::make($code),
            now()->addMinutes(10),
        );

        Mail::to($user->email)->send(new EmailVerificationCode($code));
    }

    private function emailVerificationAttemptKey(User $user, Request $request): string
    {
        return 'email-verification-attempts:'.$user->id.':'.$request->ip();
    }

    public function showRegistrationRestriction(Request $request): View|RedirectResponse
    {
        $remainingSeconds = RateLimiter::availableIn($this->registrationRestrictionKey($request));

        if ($remainingSeconds <= 0) {
            return redirect()->route('register');
        }

        return view('auth.registration-restricted', compact('remainingSeconds'));
    }

    private function registrationAttemptKey(Request $request): string
    {
        return 'registration-attempts:'.$request->ip();
    }

    private function registrationRestrictionKey(Request $request): string
    {
        return 'registration-restriction:'.$request->ip();
    }

    private function emailDeliveryFailureMessage(TransportExceptionInterface|RfcComplianceException $exception): string
    {
        report($exception);

        return $exception instanceof RfcComplianceException
            ? __(self::EMAIL_SENDER_CONFIGURATION_FAILURE)
            : __(self::EMAIL_DELIVERY_FAILURE);
    }
}
