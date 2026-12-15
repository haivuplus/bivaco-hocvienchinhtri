<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) | {{ __('Warehouse Management') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined">
    <link rel="stylesheet" href="{{ asset('assets/lib/toastr-custom/css/toastr.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/lib/fancybox/fancybox.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/lib/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/warehouse.css') }}?v={{ $appVersion }}">
</head>

<body>
    <a class="wh-skip-link" href="#main-content">{{ __('Skip to main content') }}</a>

    <div class="js-flash-messages" data-success="{{ session('success') }}" data-error="{{ session('error') }}"
        data-errors='@json($errors->all())'></div>

    <div class="wh-shell">
        @include('layouts.partials._sidebar')

        <div class="wh-main">
            @include('layouts.partials._topbar')

            <main class="wh-content" id="main-content" tabindex="-1">
                @yield('content')
            </main>

            <footer class="wh-footer">
                {{ __('Warehouse Management System') }} •
                {{ __('In – Out – Inventory – Permissions & Document Adjustment Control') }}
            </footer>
        </div>
    </div>

    <div class="wh-modal" id="js-change-password-modal" role="dialog" aria-modal="true" aria-labelledby="js-change-password-title">
        <div class="wh-modal__dialog wh-modal__dialog--sm">
            <div class="wh-modal__head">
                <h3 class="wh-modal__title" id="js-change-password-title">{{ __('Change Password') }}</h3>
                <button type="button" class="wh-modal__close js-close-modal"
                    aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                <input type="text" name="username" value="{{ auth()->user()?->username }}" autocomplete="username" hidden aria-hidden="true" tabindex="-1">
                <div class="wh-field">
                    <label for="pwd-current">{{ __('Current Password') }}</label>
                    <input id="pwd-current" type="password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="wh-field">
                    <label for="pwd-new">{{ __('New Password') }}</label>
                    <input id="pwd-new" type="password" name="password" required minlength="6" autocomplete="new-password">
                </div>
                <div class="wh-field">
                    <label for="pwd-confirm">{{ __('Confirm New Password') }}</label>
                    <input id="pwd-confirm" type="password" name="password_confirmation" required minlength="6" autocomplete="new-password">
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Update Password') }}</button>
                    <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="wh-modal" id="js-cancel-voucher-modal" role="dialog" aria-modal="true" aria-labelledby="js-cancel-voucher-title">
        <div class="wh-modal__dialog wh-modal__dialog--sm">
            <div class="wh-modal__head">
                <h3 class="wh-modal__title" id="js-cancel-voucher-title">{{ __('Cancel Voucher') }}: <span class="js-cancel-code"></span></h3>
                <button type="button" class="wh-modal__close js-close-modal"
                    aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <form method="POST" action="#" class="js-cancel-form">
                @csrf
                <div class="wh-notice">
                    {{ __('Cancelled vouchers remain in the audit log and reverse stock movements atomically.') }}
                </div>
                <div class="wh-field">
                    <label for="cancel-reason-input">{{ __('Cancellation Reason') }}</label>
                    <textarea id="cancel-reason-input" name="cancel_reason" required minlength="3"
                        placeholder="{{ __('Enter reason for cancelling this voucher...') }}"></textarea>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn wh-btn--danger">{{ __('Confirm Cancel') }}</button>
                    <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Close') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/lib/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/lib/toastr-custom/js/toastr.js') }}"></script>
    <script src="{{ asset('assets/lib/fancybox/fancybox.min.js') }}"></script>
    <script src="{{ asset('assets/lib/select2/select2.min.js') }}"></script>

    {{-- ====== I18N ====== --}}
    <script src="{{ url('/lang-js/' . app()->getLocale()) }}"></script>
    <script>
        window.trans = function(key) {
            return window.i18n?.[key] || key;
        };
    </script>
    {{-- ====== END I18N ====== --}}

    <script src="{{ asset('assets/js/warehouse.js') }}?v={{ $appVersion }}"></script>

    {{-- ====== TOAST ====== --}}
    @include('partials.toast-script')

    @stack('scripts')

    @if (!config('app.debug') || app()->environment('production'))
        {{-- ======= Disable DevTool ======= --}}
        <script disable-devtool-auto src="{{ asset('assets/lib/disable-devtool/main.js') }}"></script>
    @endif
</body>

</html>
