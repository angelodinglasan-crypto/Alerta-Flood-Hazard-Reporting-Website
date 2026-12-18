<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Sign In') }} - ALERTA</title>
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
            --crimson: #DC2626;
            --crimson-text: #B91C1C;
            --crimson-bg: #FEF2F2;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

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

        .forgot-link {
            font-size: 12px;
            font-weight: 700;
            color: var(--royal-blue);
            text-decoration: none;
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

        /* Remember Me */
        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            font-size: 12.5px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .remember-row input {
            width: 16px;
            height: 16px;
            accent-color: var(--royal-blue);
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

        /* Emergency Card */
        .emergency-card {
            background: var(--crimson-bg);
            border: 1px solid #FECACA;
            border-radius: 14px;
            padding: 16px;
            margin-top: 16px;
        }

        .emergency-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--crimson-text);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        .hotline-actions {
            display: grid;
            grid-template-columns: 1fr 1.65fr;
            gap: 10px;
        }

        .call-btn-911 {
            background: var(--crimson);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .call-btn-cdrrmd {
            background: white;
            border: 1px solid #FCA5A5;
            text-decoration: none;
            border-radius: 8px;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .call-btn-cdrrmd .label { font-size: 10px; font-weight: 700; color: var(--text-secondary); }
        .call-btn-cdrrmd .number { font-size: 13px; font-weight: 800; color: var(--crimson-text); }

        /* Error Messages */
        .error-text {
            color: var(--crimson);
            font-size: 12px;
            margin-top: 4px;
            display: block;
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
                    <a href="{{ route('login') }}" class="auth-seg-btn active">{{ __('Sign In') }}</a>
                    <a href="{{ route('register') }}" class="auth-seg-btn">{{ __('Create Account') }}</a>
                </div>

                <h1 class="auth-title">{{ __('Sign in to ALERTA') }}</h1>
                <p class="auth-subtitle">{{ __('Access community flood reporting and verified safety updates for Calapan City.') }}</p>

                <!-- Success Message -->
                @if(session('success'))
                    <div style="background: #DEF7EC; color: #03543F; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;">
                        {{ __(session('success')) }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    
                    <!-- Email -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Email Address') }} *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                            </span>
                            <input type="email" name="email" class="form-control" placeholder="juan.delacruz@gmail.com" value="{{ old('email') }}" required autofocus>
                        </div>
                        @error('email') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <div class="label-row">
                            <label class="form-label">{{ __('Password') }}</label>
                            <a href="#" class="forgot-link">{{ __('Forgot password?') }}</a>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            </span>
                            <input type="password" name="password" id="password-field" class="form-control with-toggle" placeholder="{{ __('Enter your password') }}" required>
                            <button type="button" class="password-toggle" onclick="togglePassword()">{{ __('Show') }}</button>
                        </div>
                        @error('password') <span class="error-text">{{ __($message) }}</span> @enderror
                    </div>

                    <!-- Remember Me -->
                    <label class="remember-row">
                        <input type="checkbox" name="remember">
                        {{ __('Remember me on this device') }}
                    </label>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-primary">{{ __('Sign In to ALERTA') }}</button>
                </form>

                <!-- Footer -->
                <div class="auth-footer">
                    {{ __('Don\'t have an account?') }} <a href="{{ route('register') }}">{{ __('Create Citizen Account') }}</a>
                </div>
            </div>

            <!-- Emergency Card -->
            <div class="emergency-card">
                <div class="emergency-title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    {{ __('Emergency? Contact Calapan City CDRRMO') }}
                </div>
                <div class="hotline-actions">
                    <a href="tel:911" class="call-btn-911">911</a>
                    <a href="tel:0432887521" class="call-btn-cdrrmd">
                        <span class="label">{{ __('Calapan City CDRRMO') }}</span>
                        <span class="number">(043) 288-7521</span>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- Show/Hide Password Script -->
    <script>
        function togglePassword() {
            const input = document.getElementById('password-field');
            const btn = event.target;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = @json(__('Hide'));
            } else {
                input.type = 'password';
                btn.textContent = @json(__('Show'));
            }
        }
    </script>
</body>
</html>