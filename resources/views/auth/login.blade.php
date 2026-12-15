<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('Sign In') }} | {{ __('Warehouse Management') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;600&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/warehouse.css') }}?v={{ file_exists(public_path('assets/css/warehouse.css')) ? filemtime(public_path('assets/css/warehouse.css')) : '1' }}">
</head>
<body class="wh-auth-body">
    <div class="wh-auth-card">
        <div class="wh-auth-brand">
            <div class="wh-auth-brand__mark">HD</div>
            <div>
                <h1 class="wh-auth-card__title">{{ __('Warehouse Management') }}</h1>
                <p class="wh-auth-card__sub">{{ __('In – Out – Inventory – Document Control') }}</p>
            </div>
        </div>

        @if (session('error'))
            <div class="wh-notice wh-notice--danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="wh-notice wh-notice--danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <div class="wh-field">
                <label for="login">{{ __('Username or Email') }}</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" placeholder="admin">
            </div>
            <div class="wh-field">
                <label for="password">{{ __('Password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <div class="wh-field">
                <label class="wh-checkbox-label">
                    <input type="checkbox" class="wh-checkbox" name="remember" value="1">
                    <span>{{ __('Remember me') }}</span>
                </label>
            </div>
            <button type="submit" class="wh-btn wh-auth-card__submit">{{ __('Sign In') }}</button>
        </form>
    </div>
</body>
</html>
