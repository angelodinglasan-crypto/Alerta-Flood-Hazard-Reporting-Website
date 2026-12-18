<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Verify Email') }} - ALERTA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background: #F5F7FA;
            color: #091E3E;
            font-family: 'Inter', sans-serif;
        }

        .verification-card {
            width: 100%;
            max-width: 440px;
            padding: 28px 24px;
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(9, 30, 62, 0.05);
        }

        .brand {
            margin-bottom: 24px;
            color: #135BEC;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.12em;
        }

        h1 { margin: 0 0 8px; font-size: 22px; }

        p {
            color: #64748B;
            font-size: 13px;
            line-height: 1.5;
        }

        .email-address {
            color: #091E3E;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .message {
            margin: 16px 0;
            padding: 11px 12px;
            border-radius: 8px;
            background: #EFF6FF;
            color: #1D4ED8;
            font-size: 13px;
        }

        .error {
            margin-top: 6px;
            color: #B91C1C;
            font-size: 12px;
        }

        label {
            display: block;
            margin: 20px 0 6px;
            font-size: 12px;
            font-weight: 700;
        }

        input {
            width: 100%;
            height: 48px;
            padding: 0 12px;
            border: 1px solid #CBD5E1;
            border-radius: 9px;
            font: inherit;
            font-size: 18px;
            letter-spacing: 0.25em;
        }

        input:focus {
            outline: 3px solid rgba(19, 91, 236, 0.15);
            border-color: #135BEC;
        }

        .primary-button,
        .secondary-button {
            width: 100%;
            min-height: 46px;
            margin-top: 14px;
            border-radius: 9px;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .primary-button {
            border: 0;
            background: #135BEC;
            color: white;
        }

        .secondary-button {
            border: 1px solid #CBD5E1;
            background: white;
            color: #091E3E;
        }

        .login-link {
            display: block;
            margin-top: 20px;
            color: #135BEC;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <main class="verification-card">
        <div class="brand">ALERTA</div>
        <div style="display:flex;justify-content:flex-end;">@include('components.language-switcher')</div>
        <h1>{{ __('Verify your email') }}</h1>
        <p>{{ __('Enter the 6-digit code we sent to') }} <span class="email-address">{{ $email }}</span>. {{ __('The code expires in 10 minutes.') }}</p>

        @if (session('success'))
            <div class="message" role="status">{{ __(session('success')) }}</div>
        @endif

        @if (session('email_delivery_error'))
            <div class="error" role="alert">{{ __(session('email_delivery_error')) }}</div>
        @else
            @error('email')
            <div class="error" role="alert">{{ __($message) }}</div>
            @enderror
        @endif

        <form method="POST" action="{{ route('verification.verify') }}">
            @csrf
            <label for="code">{{ __('Email verification code') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" required autofocus aria-describedby="code-error">
            @error('code')
                <div id="code-error" class="error">{{ __($message) }}</div>
            @enderror
            <button class="primary-button" type="submit">{{ __('Confirm email') }}</button>
        </form>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button class="secondary-button" type="submit">{{ __('Send a new code') }}</button>
        </form>

        <a class="login-link" href="{{ route('login') }}">{{ __('Return to sign in') }}</a>
    </main>
</body>

</html>
