<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('Sign In') }} | {{ __('Inventory Import-Export Management System') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;600&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/warehouse.css') }}?v={{ file_exists(public_path('assets/css/warehouse.css')) ? filemtime(public_path('assets/css/warehouse.css')) : '1' }}">
</head>
<body class="wh-auth-body">
    <main class="wh-auth-stage">
        <header class="wh-auth-header">
            <h1 class="wh-auth-header__title">{{ __('Inventory Import-Export Management System') }}</h1>
        </header>

        <section class="wh-auth-card" aria-labelledby="wh-auth-org-title">
            <h2 class="wh-auth-card__heading" id="wh-auth-org-title">{{ __('Academy of Politics') }}</h2>

            @if (session('error'))
                <div class="wh-auth-notice wh-auth-notice--danger" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="wh-auth-notice wh-auth-notice--danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form class="wh-auth-form" method="POST" action="{{ route('login.submit') }}">
                @csrf
                <div class="wh-auth-field">
                    <label class="wh-sr-only" for="login">{{ __('Username or Email') }}</label>
                    <input
                        class="wh-auth-input"
                        id="login"
                        type="text"
                        name="login"
                        value="{{ old('login') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="{{ __('Username or Email') }}"
                    >
                </div>

                <div class="wh-auth-field">
                    <label class="wh-sr-only" for="password">{{ __('Password') }}</label>
                    <input
                        class="wh-auth-input"
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="{{ __('Password') }}"
                    >
                </div>

                <button type="submit" class="wh-auth-submit">{{ __('Sign In') }}</button>
            </form>
        </section>
    </main>
</body>
</html>
