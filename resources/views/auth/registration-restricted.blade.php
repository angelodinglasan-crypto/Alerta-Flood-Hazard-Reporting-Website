<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Registration temporarily restricted') }} - ALERTA</title>
    <style>
        body {
            align-items: center;
            background: #F5F7FA;
            color: #091E3E;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 20px;
        }

        main {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            max-width: 460px;
            padding: 32px;
            text-align: center;
            width: 100%;
        }

        h1 {
            font-size: 22px;
            margin: 0 0 12px;
        }

        p {
            color: #475569;
            line-height: 1.5;
        }

        #countdown {
            color: #135BEC;
            font-size: 28px;
            font-variant-numeric: tabular-nums;
            font-weight: 800;
            margin: 20px 0;
        }
    </style>
</head>

<body>
    <main>
        <div style="display:flex;justify-content:flex-end;">@include('components.language-switcher')</div>
        <h1>{{ __('Registration temporarily restricted') }}</h1>
        <p>{{ __('Too many registration requests were received from this connection. Please wait before trying again.') }}</p>
        <div id="countdown" role="timer" aria-live="polite">
            {{ intdiv((int) $remainingSeconds, 60) }}:{{ str_pad((string) ((int) $remainingSeconds % 60), 2, '0', STR_PAD_LEFT) }}
        </div>
        <p>{{ __('You can return to registration when the countdown ends.') }}</p>
    </main>

    <script>
        let secondsRemaining = {{ (int) $remainingSeconds }};
        const countdown = document.getElementById('countdown');

        function updateCountdown() {
            const minutes = Math.floor(secondsRemaining / 60);
            const seconds = secondsRemaining % 60;
            countdown.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;

            if (secondsRemaining <= 0) {
                window.location.assign(@json(route('register')));
                return;
            }

            secondsRemaining -= 1;
            window.setTimeout(updateCountdown, 1000);
        }

        updateCountdown();
    </script>
</body>

</html>
