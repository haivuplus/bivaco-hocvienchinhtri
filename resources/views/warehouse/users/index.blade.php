@extends('layouts.warehouse')

@section('title', __('Users'))
@section('breadcrumb', __('USERS'))
@section('page_title', __('Users'))
@section('page_desc', __('Manage staff accounts, roles, assigned unit scope, and access status'))

@section('content')
    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('User List') }}</h2>

        <form method="GET" action="{{ route('users.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="user_filter_search">{{ __('Search') }}</label>
                <input id="user_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Full name, username...') }}">
            </div>
            <div class="wh-field">
                <label for="user_filter_unit_id">{{ __('Unit') }}</label>
                <select id="user_filter_unit_id"
                        name="unit_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.units') }}"
                        data-scope="manage"
                        data-include-all-units="1"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @if (($filters['unit_id'] ?? '') === 'all_units')
                        <option value="all_units" selected>{{ __('All units') }}</option>
                    @endif
                    @foreach ($filterUnits as $unit)
                        <option value="{{ $unit->id }}" @selected((string) ($filters['unit_id'] ?? '') === (string) $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="user_filter_role_id">{{ __('Role') }}</label>
                <select id="user_filter_role_id" name="role_id">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((int) ($filters['role_id'] ?? 0) === $role->id)>{{ __($role->label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="user_filter_is_active">{{ __('Status') }}</label>
                <select id="user_filter_is_active" name="is_active">
                    <option value="">{{ __('All') }}</option>
                    <option value="1" @selected(($filters['is_active'] ?? '') === '1')>{{ __('Active') }}</option>
                    <option value="0" @selected(($filters['is_active'] ?? '') === '0')>{{ __('Locked') }}</option>
                </select>
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Full Name') }}</th>
                        <th>{{ __('Username') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Assigned Unit') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td><strong>{{ $u->name }}</strong><br><small class="wh-muted">{{ $u->email }}</small></td>
                            <td><code>{{ $u->username }}</code></td>
                            <td>{{ __($u->role?->label ?? 'Unassigned') }}</td>
                            <td>{{ $u->unit?->name ?? __('All units') }}</td>
                            <td>
                                @if ($u->isActiveAccount())
                                    <span class="wh-tag wh-tag--ok">{{ __('Active') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--bad">{{ __('Locked') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('users.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-user"
                                                data-action="{{ route('users.update', $u) }}"
                                                data-name="{{ $u->name }}"
                                                data-username="{{ $u->username }}"
                                                data-email="{{ $u->email }}"
                                                data-role="{{ $u->role_id }}"
                                                data-unit="{{ $u->unit_id }}"
                                                data-unit-name="{{ $u->unit?->name }}"
                                                data-expires="{{ $u->expires_at?->format('Y-m-d') }}"
                                                data-active="{{ $u->is_active ? 1 : 0 }}">
                                            {{ __('Edit') }}
                                        </button>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.toggle-status', $u) }}" class="wh-inline-form">
                                                @csrf
                                                <button type="submit" class="wh-btn wh-btn--secondary wh-btn--sm">
                                                    {{ $u->is_active ? __('Lock') : __('Unlock') }}
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                    @if (has_permission('users.delete') && $u->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this user?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="wh-btn wh-btn--danger wh-btn--sm">{{ __('Delete') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="wh-muted">{{ __('No users found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $users->firstItem() ?? 0, 'to' => $users->lastItem() ?? 0, 'total' => $users->total()]) }}</div>
            {{ $users->links() }}
        </div>
    </section>

    @if (has_permission('users.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Add User') }}</h2>
            <form method="POST" action="{{ route('users.store') }}">
                @csrf
                <div class="wh-form-grid">
                    <div class="wh-field"><label for="create_user_name" class="wh-required">{{ __('Full Name') }}</label><input id="create_user_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="{{ __('Full name') }}"></div>
                    <div class="wh-field"><label for="create_user_username" class="wh-required">{{ __('Username') }}</label><input id="create_user_username" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" placeholder="{{ __('Account username') }}"></div>
                    <div class="wh-field"><label for="create_user_email">{{ __('Email (optional)') }}</label><input id="create_user_email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="user@example.com"></div>
                    <div class="wh-field"><label for="create_user_password" class="wh-required">{{ __('Password') }}</label><input id="create_user_password" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="{{ __('Minimum 6 characters') }}"></div>
                    <div class="wh-field">
                        <label for="create_user_role" class="wh-required">{{ __('Role') }}</label>
                        <select id="create_user_role" name="role_id" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((int) old('role_id') === $role->id)>{{ __($role->label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="create_user_unit">{{ __('Assigned Unit') }}</label>
                        <select id="create_user_unit"
                                name="unit_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.units') }}"
                                data-scope="manage"
                                data-placeholder="{{ __('All units') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('All units') }}</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((int) old('unit_id') === $unit->id)>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field"><label for="create_user_expires">{{ __('Expiry Date (optional)') }}</label><input id="create_user_expires" type="date" name="expires_at" value="{{ old('expires_at') }}"></div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1" checked> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Add User') }}</button>
                </div>
            </form>
        </section>
    @endif

    <div class="wh-modal" id="js-edit-user-modal" role="dialog" aria-modal="true" aria-labelledby="edit-user-modal-title">
        <div class="wh-modal__dialog">
            <div class="wh-modal__head">
                <h3 id="edit-user-modal-title" class="wh-modal__title">{{ __('Edit User') }}</h3>
                <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <form method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="wh-form-grid wh-form-grid--2">
                    <div class="wh-field"><label for="edit_user_name" class="wh-required">{{ __('Full Name') }}</label><input id="edit_user_name" type="text" name="name" required autocomplete="name"></div>
                    <div class="wh-field"><label for="edit_user_username" class="wh-required">{{ __('Username') }}</label><input id="edit_user_username" type="text" name="username" required autocomplete="username"></div>
                    <div class="wh-field"><label for="edit_user_email">{{ __('Email') }}</label><input id="edit_user_email" type="email" name="email" autocomplete="email"></div>
                    <div class="wh-field"><label for="edit_user_password">{{ __('New Password (leave blank to keep)') }}</label><input id="edit_user_password" type="password" name="password" minlength="6" autocomplete="new-password"></div>
                    <div class="wh-field">
                        <label for="edit_user_role" class="wh-required">{{ __('Role') }}</label>
                        <select id="edit_user_role" name="role_id" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ __($role->label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="edit_user_unit">{{ __('Assigned Unit') }}</label>
                        <select id="edit_user_unit"
                                name="unit_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.units') }}"
                                data-scope="manage"
                                data-placeholder="{{ __('All units') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('All units') }}</option>
                        </select>
                    </div>
                    <div class="wh-field"><label for="edit_user_expires">{{ __('Expiry Date') }}</label><input id="edit_user_expires" type="date" name="expires_at"></div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1"> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Save Changes') }}</button>
                    <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
