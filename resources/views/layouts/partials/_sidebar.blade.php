<aside class="wh-sidebar">
    <a class="wh-brand" href="{{ route('dashboard.index') }}">
        <span class="wh-brand__mark">HD</span>
        <span>
            {{ __('WAREHOUSE') }}
            <small class="wh-brand__sub">{{ __('In – Out – Stock') }}</small>
        </span>
    </a>

    <div class="wh-nav-heading">{{ __('Navigation') }}</div>
    <nav class="wh-nav" aria-label="{{ __('Warehouse Navigation') }}">
        @if (has_permission('dashboard.view'))
            <a href="{{ route('dashboard.index') }}" class="wh-nav__link {{ request()->routeIs('dashboard.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">dashboard</i>
                <span>{{ __('Overview') }}</span>
            </a>
        @endif

        @if (has_permission('receipts.view'))
            <a href="{{ route('receipts.index') }}" class="wh-nav__link {{ request()->routeIs('receipts.index', 'receipts.show', 'receipts.edit') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">south_west</i>
                <span>{{ __('Goods Receipts') }}</span>
            </a>
        @endif

        @if (has_permission('issues.view'))
            <a href="{{ route('issues.index') }}" class="wh-nav__link {{ request()->routeIs('issues.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">north_east</i>
                <span>{{ __('Goods Issues') }}</span>
            </a>
        @endif

        @if (has_permission(['adjustments.view', 'discrepancies.view']))
            <a href="{{ route('adjustments.index') }}" class="wh-nav__link {{ request()->routeIs('adjustments.*', 'receipts.adjustments.*', 'discrepancies.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">rule</i>
                <span>{{ __('Adjustments & Discrepancies') }}</span>
                @if (($pendingControlCount ?? 0) > 0)
                    <span class="wh-nav__badge" aria-label="{{ __(':count pending items', ['count' => $pendingControlCount]) }}">{{ $pendingControlCount }}</span>
                @endif
            </a>
        @endif

        @if (has_permission('inventory.view'))
            <a href="{{ route('inventory.index') }}" class="wh-nav__link {{ request()->routeIs('inventory.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">inventory_2</i>
                <span>{{ __('Inventory') }}</span>
            </a>
        @endif

        @if (has_permission(['reports.view_unit', 'reports.view_all']))
            <a href="{{ route('reports.index') }}" class="wh-nav__link {{ request()->routeIs('reports.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">assessment</i>
                <span>{{ __('Reports') }}</span>
            </a>
        @endif

        @if (has_permission('departments.view'))
            <a href="{{ route('departments.index') }}" class="wh-nav__link {{ request()->routeIs('departments.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">apartment</i>
                <span>{{ __('Departments') }}</span>
            </a>
        @endif

        @if (has_permission('units.view'))
            <a href="{{ route('units.index') }}" class="wh-nav__link {{ request()->routeIs('units.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">warehouse</i>
                <span>{{ __('Units / Warehouses') }}</span>
            </a>
        @endif

        @if (has_permission('items.view'))
            <a href="{{ route('items.index') }}" class="wh-nav__link {{ request()->routeIs('items.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">category</i>
                <span>{{ __('Items') }}</span>
            </a>
        @endif

        @if (has_permission('users.view'))
            <a href="{{ route('users.index') }}" class="wh-nav__link {{ request()->routeIs('users.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">group</i>
                <span>{{ __('Users') }}</span>
            </a>
        @endif

        @if (has_permission('positions.view'))
            <a href="{{ route('positions.index') }}" class="wh-nav__link {{ request()->routeIs('positions.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">badge</i>
                <span>{{ __('Positions') }}</span>
            </a>
        @endif

        @if (has_permission('ranks.view'))
            <a href="{{ route('ranks.index') }}" class="wh-nav__link {{ request()->routeIs('ranks.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">military_tech</i>
                <span>{{ __('Ranks') }}</span>
            </a>
        @endif

        @if (has_permission('roles.view'))
            <a href="{{ route('roles.index') }}" class="wh-nav__link {{ request()->routeIs('roles.*') ? 'wh-nav__link--active' : '' }}">
                <i class="material-icons-outlined wh-nav__icon" aria-hidden="true">admin_panel_settings</i>
                <span>{{ __('Roles & Permissions') }}</span>
            </a>
        @endif
    </nav>

    <div class="wh-sidebar__foot">
        <div class="wh-locale-switch">
            <a href="{{ route('locale.switch', 'vi') }}" class="wh-locale-switch__btn {{ app()->getLocale() === 'vi' ? 'wh-locale-switch__btn--active' : '' }}">VI</a>
            <a href="{{ route('locale.switch', 'en') }}" class="wh-locale-switch__btn {{ app()->getLocale() === 'en' ? 'wh-locale-switch__btn--active' : '' }}">EN</a>
        </div>
    </div>
</aside>
