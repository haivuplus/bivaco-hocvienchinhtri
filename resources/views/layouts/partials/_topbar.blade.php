@php
    $currentUser = auth()->user();
    $currentUser?->loadMissing(['role:id,label', 'position:id,name', 'rank:id,name', 'unit:id,name']);
@endphp

<header class="wh-topbar">
    <div>
        <div class="wh-breadcrumb">{{ __('WAREHOUSE') }} / @yield('breadcrumb', __('OVERVIEW'))</div>
        <h1 class="wh-topbar__title">@yield('page_title', __('Overview'))</h1>
        <p class="wh-topbar__desc">@yield('page_desc', __('Inventory control dashboard across units'))</p>
    </div>

    <div class="wh-topbar__actions">
        <div class="wh-profile">
            <span class="wh-status-dot"></span>
            <span>{{ $currentUser?->name }}</span>
            <span class="wh-profile__sub">
                @if ($currentUser?->rank)
                    {{ $currentUser->rank->name }} •
                @endif
                @if ($currentUser?->position)
                    {{ $currentUser->position->name }} •
                @endif
                {{ __($currentUser?->role?->label ?? 'User') }}
                •
                {{ $currentUser?->unit?->name ?? __('All units') }}
            </span>
        </div>

        <button type="button" class="wh-btn wh-btn--secondary wh-btn--sm js-open-modal" data-modal-target="#js-change-password-modal">
            <i class="material-icons-outlined" aria-hidden="true">key</i>
            <span>{{ __('Password') }}</span>
        </button>

        <form method="POST" action="{{ route('logout') }}" class="wh-inline-form">
            @csrf
            <button type="submit" class="wh-btn wh-btn--secondary wh-btn--sm">
                <i class="material-icons-outlined" aria-hidden="true">logout</i>
                <span>{{ __('Logout') }}</span>
            </button>
        </form>
    </div>
</header>
