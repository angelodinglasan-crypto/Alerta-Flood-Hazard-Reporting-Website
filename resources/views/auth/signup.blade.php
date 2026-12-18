<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Create Account') }} - ALERTA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #091E3E;
            --royal-blue: #135BEC;
            --royal-blue-hover: #0F4CC7;
            --bg-gray: #F5F7FA;
            --text-primary: #091E3E;
            --text-secondary: #64748B;
            --border-color: #E2E8F0;
            --border-control: #CBD5E1;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-gray);
            color: var(--text-primary);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Top Navy Header */
        .app-topbar {
            background: var(--navy);
            color: white;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 10;
        }

        .brand-group h1 {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.06em;
            margin-bottom: 2px;
        }

        .brand-group p {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #93C5FD;
        }

        .barangay-pill {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #E2E8F0;
            font-size: 11px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .live-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10B981;
        }

        /* Main Container */
        .main-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 24px 16px;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 420px;
        }

        /* Auth Card */
        .auth-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px 20px;
            box-shadow: 0 4px 16px rgba(9, 30, 62, 0.04);
        }

        /* Segmented Toggle */
        .auth-segmented {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--bg-gray);
            border: 1px solid var(--border-color);
            border-radius: 11px;
            padding: 4px;
            margin-bottom: 24px;
        }

        .auth-seg-btn {
            height: 38px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .auth-seg-btn.active {
            background: white;
            color: var(--text-primary);
            font-weight: 700;
            box-shadow: 0 1px 3px rgba(9, 30, 62, 0.08);
        }

        /* Headings */
        .auth-title {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .auth-subtitle {
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.45;
            margin-bottom: 24px;
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: 16px;
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-hint {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: var(--text-secondary);
            pointer-events: none;
            display: flex;
        }

        .form-control {
            width: 100%;
            height: 48px;
            padding: 0 14px 0 40px;
            border-radius: 10px;
            border: 1px solid var(--border-control);
            font-size: 14px;
            color: var(--text-primary);
            outline: none;
            transition: border-color 0.15s;
        }

        .form-control:focus {
            border-color: var(--royal-blue);
            box-shadow: 0 0 0 3px rgba(19, 91, 236, 0.12);
        }

        .registration-form.was-validated .form-control:required:invalid {
            border-color: #DC2626;
            background-color: #FEF2F2;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
        }

        .registration-form.was-validated .terms-row input:required:invalid {
            outline: 2px solid #DC2626;
            outline-offset: 2px;
        }

        .national-id-upload {
            position: relative;
        }

        .national-id-input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .national-id-picker {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 76px;
            padding: 12px;
            border: 1px dashed #94A3B8;
            border-radius: 10px;
            background: #F8FAFC;
            color: var(--text-primary);
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .national-id-picker:hover {
            border-color: var(--royal-blue);
            background: #EFF6FF;
        }

        .national-id-input:focus-visible+.national-id-picker {
            outline: 3px solid rgba(19, 91, 236, 0.2);
            outline-offset: 2px;
            border-color: var(--royal-blue);
        }

        .national-id-icon {
            display: grid;
            place-items: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #DBEAFE;
            color: var(--royal-blue);
        }

        .national-id-copy {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
        }

        .national-id-copy strong {
            font-size: 12px;
            font-weight: 700;
        }

        .national-id-copy small {
            color: var(--text-secondary);
            font-size: 10px;
            line-height: 1.4;
        }

        .national-id-browse {
            flex: 0 0 auto;
            padding: 8px 10px;
            border: 1px solid #BFDBFE;
            border-radius: 7px;
            background: white;
            color: var(--royal-blue);
            font-size: 11px;
            font-weight: 700;
        }

        .national-id-selected {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-height: 28px;
            margin-top: 6px;
            color: var(--text-secondary);
            font-size: 11px;
        }

        .national-id-filename {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .national-id-remove {
            flex: 0 0 auto;
            border: 0;
            background: transparent;
            color: #B91C1C;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
        }

        .national-id-remove[hidden] {
            display: none;
        }

        .form-control.with-toggle {
            padding-right: 60px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-secondary);
            cursor: pointer;
        }

        /* Role Callout */
        .role-callout {
            background: #F8FAFC;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 12px;
            font-size: 11.5px;
            color: #475569;
            line-height: 1.45;
            margin-bottom: 16px;
        }

        .role-callout strong {
            color: var(--text-primary);
        }

        /* Terms Checkbox */
        .terms-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 11.5px;
            color: #475569;
            line-height: 1.45;
        }

        .terms-row input {
            width: 16px;
            height: 16px;
            margin-top: 2px;
            accent-color: var(--royal-blue);
            flex-shrink: 0;
            cursor: pointer;
        }

        .terms-link {
            color: var(--royal-blue);
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            font-size: 11.5px;
        }

        .terms-link:hover {
            text-decoration: underline;
        }

        /* Primary Button */
        .btn-primary {
            width: 100%;
            height: 48px;
            background: var(--royal-blue);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
            margin-bottom: 20px;
        }

        .btn-primary:hover {
            background: var(--royal-blue-hover);
        }

        /* Footer Links */
        .auth-footer {
            text-align: center;
            font-size: 13px;
            color: var(--text-secondary);
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .auth-footer a {
            color: var(--royal-blue);
            font-weight: 700;
            text-decoration: none;
        }

        /* Error Messages */
        .error-text {
            color: #DC2626;
            font-size: 12px;
            margin-top: 4px;
            display: block;
        }

        /* =========================================
           TERMS & CONDITIONS BOTTOM SHEET MODAL
        ========================================= */
        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(9, 30, 62, 0.52);
            z-index: 9999;

            /* ADD THIS LINE TO HIDE IT INITIALLY */
            display: none;

            align-items: flex-end;
            justify-content: center;
        }

        .sheet-backdrop.active {
            display: flex;
        }

        .google-sheet {
            width: 100%;
            max-width: 480px;
            /* Looks good on desktop too */
            background: #FFFFFF;
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
            padding: 12px 20px 24px 20px;
            box-shadow: 0 -10px 30px rgba(9, 30, 62, 0.2);
            max-height: 85%;
            display: flex;
            flex-direction: column;
        }

        .sheet-handle {
            width: 36px;
            height: 4px;
            border-radius: 999px;
            background: #CBD5E1;
            margin: 0 auto 12px auto;
        }

        .sheet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .badge-blue {
            background: #DBEAFE;
            color: var(--royal-blue);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .close-btn {
            border: none;
            background: none;
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .sheet-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .sheet-content {
            overflow-y: auto;
            font-size: 12px;
            color: #475569;
            line-height: 1.55;
            padding-right: 4px;
            margin-bottom: 14px;
        }

        .sheet-content p {
            margin-bottom: 10px;
        }

        .sheet-content strong {
            color: var(--text-primary);
        }
    </style>
</head>

<body>

    <!-- Top Header -->
    <header class="app-topbar">
        <div class="brand-group">
            <h1>ALERTA</h1>
            <p>{{ __('FLOOD HAZARD REPORTING') }}</p>
        </div>
        <div class="barangay-pill">
            <div class="live-dot"></div>
            {{ __('Barangay Bucayao, Calapan City') }}
            @include('components.language-switcher')
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-container">
        <div class="auth-wrapper">

            <div class="auth-card">
                <!-- Segmented Toggle -->
                <div class="auth-segmented">
                    <a href="{{ route('login') }}" class="auth-seg-btn">{{ __('Sign In') }}</a>
                    <a href="{{ route('register') }}" class="auth-seg-btn active">{{ __('Create Account') }}</a>
                </div>

                <h1 class="auth-title">{{ __('Create Citizen Account') }}</h1>
                <p class="auth-subtitle">{{ __('Create an account to submit hazard reports. Enter your complete address and provide a clear, valid photo of your government-issued identification for account review.') }}
                </p>

                <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data"
                    class="registration-form {{ $errors->any() ? 'was-validated' : '' }}">
                    @csrf

                    <!-- Email -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Email Address') }} *</label>
                            <span style="font-size: 11px; color: #135BEC; font-weight: 600;">{{ __('OTP verification required') }}</span>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z">
                                    </path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </span>
                            <input type="email" name="email" class="form-control" placeholder="juan.delacruz@gmail.com"
                                value="{{ old('email') }}" required>
                        </div>
                        @error('email') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Full Name -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Full Name') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </span>
                            <input type="text" name="name" class="form-control" placeholder="Juan Dela Cruz"
                                value="{{ old('name') }}" required>
                        </div>
                        @error('name') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>
                    <!-- Birthday -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Birthday') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </span>
                            <input type="date" name="birthday" class="form-control" value="{{ old('birthday') }}"
                                required>
                        </div>
                        @error('birthday') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Contact Number -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Contact Number') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z">
                                    </path>
                                </svg>
                            </span>
                            <input type="text" name="phone" class="form-control" placeholder="{{ __('e.g., 09171234567') }}"
                                value="{{ old('phone') }}" maxlength="11" pattern="[0-9]{11}"
                                title="{{ __('Please enter exactly 11 digits') }}" required>
                        </div>
                        @error('phone') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- National ID Upload -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label" for="national-id">{{ __('Valid government-issued ID image') }} *</label>
                        </div>
                        <div class="national-id-upload">
                            <input type="file" id="national-id" name="national_id" class="national-id-input"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                aria-describedby="national-id-filename national-id-help" required>
                            <label class="national-id-picker" for="national-id">
                                <span class="national-id-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 16V4"></path>
                                        <path d="m7 9 5-5 5 5"></path>
                                        <path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"></path>
                                    </svg>
                                </span>
                                <span class="national-id-copy">
                                    <strong>{{ __('Choose a National ID image') }}</strong>
                                    <small>{{ __('JPG, PNG, or WebP · Up to 5 MB · Make sure the name and ID number are legible') }}</small>
                                </span>
                                <span class="national-id-browse">{{ __('Browse') }}</span>
                            </label>
                            <div class="national-id-selected">
                                <span class="national-id-filename" id="national-id-filename" aria-live="polite">{{ __('No file selected') }}</span>
                                <button class="national-id-remove" id="national-id-remove" type="button"
                                    hidden>{{ __('Remove') }}</button>
                            </div>
                        </div>
                        <span class="form-hint" id="national-id-help">{{ __('Required for application review. The image is stored privately and is not automatically verified with PhilSys.') }}</span>
                        @error('national_id') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Complete Address -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label" for="address">{{ __('Complete Address') }} *</label>
                        </div>
                        <textarea id="address" name="address" class="form-control" rows="3" maxlength="1000"
                            placeholder="{{ __('House/lot number, street, sitio, and other directions') }}"
                            autocomplete="street-address" required>{{ old('address') }}</textarea>
                        @error('address') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Barangay -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label" for="barangay">{{ __('Barangay') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                            </span>
                            <input type="text" id="barangay" name="barangay" class="form-control"
                                list="calapan-barangays" value="{{ old('barangay') }}"
                                placeholder="{{ __('Search or select your barangay') }}" autocomplete="off" spellcheck="false"
                                required aria-label="{{ __('Search Calapan City barangays') }}">
                            <datalist id="calapan-barangays">
                                @foreach ($barangays as $barangay)
                                    <option value="{{ $barangay }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        @error('barangay') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label" for="sitio">{{ __('Sitio (optional)') }}</label>
                        </div>
                        <input type="text" id="sitio" name="sitio" class="form-control" maxlength="100"
                            value="{{ old('sitio') }}" autocomplete="address-line2">
                        @error('sitio') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>


                    <div class="form-group">
                        <label style="align-items:flex-start;display:flex;gap:8px;font-size:12px;line-height:1.5;">
                            <input type="checkbox" name="email_opt_in" value="1" @checked(old('email_opt_in'))>
                            <span>{{ __('Email me important system notifications and local advisories. You can change this later.') }}</span>
                        </label>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Password') }} *</label>
                            <span class="form-hint">{{ __('Min. 8 characters') }}</span>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" name="password" id="reg-password" class="form-control with-toggle"
                                placeholder="{{ __('Create a strong password') }}" required>
                            <button type="button" class="password-toggle"
                                onclick="togglePassword('reg-password', this)">{{ __('Show') }}</button>
                        </div>
                        @error('password') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Confirm Password') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" name="password_confirmation" class="form-control"
                                placeholder="{{ __('Confirm your password') }}" required>
                        </div>
                    </div>

                    <!-- Role Callout -->
                    <div class="role-callout">
                        {{ __('Self-registered accounts receive') }} <strong>{{ __('Citizen Reporter') }}</strong> {{ __('access. National ID uploads are optional, stored privately, and are not automatically verified with PhilSys.') }}
                    </div>


                    <!-- Terms & Conditions -->
                    <label class="terms-row">
                        <input type="checkbox" id="terms-checkbox" required>
                        <span>
                            {{ __('I agree to the') }} <button type="button" class="terms-link" onclick="openTerms()">{{ __('Terms & Conditions') }}</button> {{ __('and') }} <strong>{{ __('Republic Act No. 10173 (Data Privacy Act)') }}</strong>
                            {{ __('regarding truthful flood hazard reporting.') }}
                        </span>
                    </label>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-primary">{{ __('Create Citizen Account') }}</button>
                </form>

                <!-- Footer -->
                <div class="auth-footer">
                    {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign In') }}</a>
                </div>
            </div>

        </div>
    </div>

    <!-- TERMS & CONDITIONS BOTTOM SHEET MODAL -->
    <div id="terms-modal" class="sheet-backdrop">
        <div class="google-sheet">
            <div class="sheet-handle"></div>

            <div class="sheet-header">
                <span class="badge-blue">{{ __('TERMS & DATA PRIVACY') }}</span>
                <!-- Notice we added onclick="hideTerms()" here -->
                <button type="button" class="close-btn" onclick="hideTerms()">{{ __('Close') }}</button>
            </div>

            <h3 class="sheet-title">{{ __('ALERTA Citizen Terms & Conditions') }}</h3>

            <div class="sheet-content">
                <p>
                    <strong>{{ __('1. Truthful Emergency Reporting:') }}</strong> {{ __('By creating an ALERTA Citizen account in Barangay Bucayao, Calapan City, you agree to submit only accurate, firsthand flood and hazard reports. Submitting fabricated or prank reports delays life-saving CDRRMO rescue operations and may result in permanent account suspension and legal accountability.') }}
                </p>
                <p>
                    <strong>{{ __('2. Optional National ID Upload:') }}</strong> {{ __('Uploading a National ID is optional. ALERTA does not automatically verify uploaded IDs with PhilSys, and an uploaded image must not be treated as a verified identity.') }}
                </p>
                <p>
                    <strong>{{ __('3. Data Privacy Act (RA 10173):') }}</strong> {{ __('Personal information, GPS coordinates, and submitted ID images are processed for account management. Uploaded ID images are stored privately and can only be viewed by authorized Superadmins.') }}
                </p>
            </div>

            <!-- This button ACCEPTS and CHECKS the box -->
            <button type="button" class="btn-primary" onclick="acceptTerms()" style="margin-bottom: 0;">
                {{ __('I Understand & Agree') }}
            </button>
        </div>
    </div>

    <script>
        // Show/Hide Password
        function togglePassword(id, btn) {
            const input = document.getElementById(id);
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = @json(__('Hide'));
            } else {
                input.type = 'password';
                btn.textContent = @json(__('Show'));
            }
        }

        // Open the Terms Modal
        function openTerms() {
            // Change display to flex so it shows up
            document.getElementById('terms-modal').style.display = 'flex';
        }

        // Close the modal WITHOUT checking the box
        function hideTerms() {
            document.getElementById('terms-modal').style.display = 'none';
        }

        // Accept terms: Close modal AND check the box
        function acceptTerms() {
            document.getElementById('terms-modal').style.display = 'none';
            document.getElementById('terms-checkbox').checked = true;
        }

        // Close modal if user clicks outside the sheet
        document.getElementById('terms-modal').addEventListener('click', function (e) {
            if (e.target === this) {
                hideTerms();
            }
        });

        const registrationForm = document.querySelector('.registration-form');
        registrationForm.addEventListener('invalid', function () {
            this.classList.add('was-validated');
        }, true);

        const nationalIdInput = document.getElementById('national-id');
        const nationalIdFilename = document.getElementById('national-id-filename');
        const nationalIdRemove = document.getElementById('national-id-remove');

        nationalIdInput.addEventListener('change', function () {
            const selectedFile = this.files[0];
            nationalIdFilename.textContent = selectedFile ? selectedFile.name : @json(__('No file selected'));
            nationalIdRemove.hidden = !selectedFile;
        });

        nationalIdRemove.addEventListener('click', function () {
            nationalIdInput.value = '';
            nationalIdFilename.textContent = @json(__('No file selected'));
            this.hidden = true;
        });
    </script>
</body>

</html>