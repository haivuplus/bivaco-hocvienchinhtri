<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? __('Error') }} | {{ config('app.name', 'Khonhaso') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined">
    @if (file_exists(public_path('assets/css/error-page.css')))
        <link rel="stylesheet" href="{{ asset('assets/css/error-page.css') }}?v={{ filemtime(public_path('assets/css/error-page.css')) }}">
    @else
        <link rel="stylesheet" href="{{ asset('assets/css/warehouse.css') }}?v={{ file_exists(public_path('assets/css/warehouse.css')) ? filemtime(public_path('assets/css/warehouse.css')) : '1' }}">
    @endif
</head>

<body class="err-body">
    <main class="err-shell">
        <section class="err-card" aria-labelledby="err-title">
            <div class="err-card__icon-wrap" aria-hidden="true">
                <span class="material-icons-outlined err-card__icon">gpp_maybe</span>
            </div>

            <div class="err-card__code">@yield('code')</div>
            <h1 id="err-title" class="err-card__message">@yield('message')</h1>
            <p class="err-card__desc">@yield('desc')</p>

            <div class="err-card__actions">
                <a href="{{ url('/') }}" class="err-btn err-btn--primary">
                    <span class="material-icons-outlined" aria-hidden="true">home</span>
                    <span>{{ __('Back to home') }}</span>
                </a>
                @if (url()->previous() && url()->previous() !== url()->current())
                    <a href="{{ url()->previous() }}" class="err-btn err-btn--secondary">
                        <span class="material-icons-outlined" aria-hidden="true">arrow_back</span>
                        <span>{{ __('Quay lại') }}</span>
                    </a>
                @endif
            </div>

            <div class="err-card__brand">{{ config('app.name', 'Khonhaso') }}</div>
        </section>
    </main>
</body>

</html>
