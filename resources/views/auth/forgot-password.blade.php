<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Reset password · {{ config('app.name') }}</title>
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
            input[type="email"] {
                width: 100%;
                box-sizing: border-box;
                padding: 0.45rem 0.5rem;
                font: inherit;
                border: 1px solid #888;
            }
            button { margin-top: 1rem; padding: 0.5rem 1rem; font: inherit; cursor: pointer; }
            .hint { color: #555; }
            .errors { background: #fde8e8; color: #7f1d1d; padding: 0.75rem; }
            .status { background: #e8f5e9; color: #1b5e20; padding: 0.75rem; margin-bottom: 1rem; }
            @media (prefers-color-scheme: dark) {
                body { color: #ededec; background: #0a0a0a; }
                input[type="email"] { color: #ededec; background: #1e1e1e; border-color: #777; }
                .hint { color: #b0b0a8; }
                .errors { background: #3b1515; color: #fecaca; }
                .status { background: #14301a; color: #bbf7d0; }
            }
        </style>
    </head>
    <body>
        <img class="logo" src="{{ asset('images/easm-logo.svg') }}" alt="EASM" width="160" height="183">
        <h1>Reset password</h1>
        <p class="hint">We email a one-time link for local-password accounts. Cloudron-only accounts cannot reset a password here.</p>

        @if (session('status'))
            <div class="status" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            <button type="submit">Email reset link</button>
        </form>

        <p><a href="{{ route('login') }}">Back to sign in</a></p>
    </body>
</html>
