<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Choose a new password · {{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('images/pwa/easm.svg') }}" type="image/svg+xml">
        <link rel="stylesheet" href="{{ asset('css/easm.css') }}?v={{ @filemtime(public_path('css/easm.css')) }}">
        <style>
            :root { color-scheme: light dark; }
            body {
                font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
                margin: 2rem auto;
                max-width: 40rem;
                line-height: 1.5;
                color: #1b1b18;
                background: #fff;
                padding: 0 1rem;
            }
            label { display: block; margin: 0.75rem 0 0.25rem; font-weight: 500; }
            input[type="email"], input[type="password"] {
                width: 100%;
                box-sizing: border-box;
                padding: 0.45rem 0.5rem;
                font: inherit;
                border: 1px solid #888;
            }
            button { margin-top: 1rem; padding: 0.5rem 1rem; font: inherit; cursor: pointer; }
            .errors { background: #fde8e8; color: #7f1d1d; padding: 0.75rem; }
            @media (prefers-color-scheme: dark) {
                body { color: #ededec; background: #0a0a0a; }
                input[type="email"], input[type="password"] { color: #ededec; background: #1e1e1e; border-color: #777; }
                .errors { background: #3b1515; color: #fecaca; }
            }
        </style>
    </head>
    <body>
        <img class="logo" src="{{ asset('images/easm-logo.svg') }}" alt="EASM" width="160" height="183">
        <h1>Choose a new password</h1>

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username">

            <label for="password">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">

            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

            <button type="submit">Reset password</button>
        </form>
    </body>
</html>
