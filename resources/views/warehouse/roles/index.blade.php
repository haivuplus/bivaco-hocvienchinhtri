@extends('layouts.warehouse')

@section('title', __('Roles & Permissions'))
@section('breadcrumb', __('ROLES & PERMISSIONS'))
@section('page_title', __('Roles & Permissions'))
@section('page_desc', __('Role permission matrix enforced by server-side Laravel middleware and unit scope'))

@section('content')
    <section class="wh-card" id="roles-list-section">
        <h2 class="wh-card__title">{{ __('Role List') }}</h2>

        @if (has_permission('roles.create'))
            <form method="POST" action="{{ route('roles.store') }}" class="wh-filter-bar">
                @csrf
                <div class="wh-field">
                    <label for="create_role_label" class="wh-required">{{ __('Role Name') }}</label>
                    <input id="create_role_label" type="text" name="label" value="{{ old('label') }}" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter role name') }}">
                </div>
                <div class="wh-field">
                    <label for="create_role_description">{{ __('Description') }}</label>
                    <input id="create_role_description" type="text" name="description" value="{{ old('description') }}" maxlength="255" autocomplete="off" placeholder="{{ __('Short role responsibility description (optional)') }}">
                </div>
                <div class="wh-field wh-field--actions">
                    <button type="submit" class="wh-btn">{{ __('Add Role') }}</button>
                </div>
            </form>
        @endif

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Role Name') }}</th>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th class="wh-table__num">{{ __('User Count') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td><strong>{{ __($role->label) }}</strong></td>
                            <td><code class="wh-code">{{ $role->name }}</code></td>
                            <td>{{ $role->description ? __($role->description) : '—' }}</td>
                            <td class="wh-table__num">{{ format_qty($role->users_count ?? 0) }}</td>
                            <td>
                                @if ($role->is_system)
                                    <span class="wh-tag wh-tag--blue">{{ __('System Role') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--ok">{{ __('Custom Role') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('roles.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-role"
                                                data-action="{{ route('roles.update', $role) }}"
                                                data-label="{{ __($role->label) }}"
                                                data-description="{{ $role->description ? __($role->description) : '' }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('roles.delete') && ! $role->is_system)
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this role?') }}">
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
                            <td colspan="6" class="wh-muted">{{ __('No roles found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Role Permission Matrix') }}</h2>

        <div class="wh-notice wh-notice--info">
            {{ __('All permissions configured below are enforced directly by Laravel route middleware, Form Requests, and unit scope policies.') }}
        </div>

        <form method="POST" action="{{ route('roles.matrix.update') }}">
            @csrf
            <div class="wh-table-scroll">
                <table class="wh-table">
                    <thead>
                        <tr>
                            <th>{{ __('Module / Permission') }}</th>
                            @foreach ($roles as $role)
                                <th>
                                    {{ __($role->label) }}
                                    @if (has_permission('roles.edit'))
                                        <br>
                                        <button type="button" class="wh-btn wh-btn--secondary wh-btn--sm js-toggle-role-column" data-role-id="{{ $role->id }}">
                                            {{ __('Toggle All') }}
                                        </button>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groupedPermissions as $module => $perms)
                            <tr>
                                <th colspan="{{ $roles->count() + 1 }}">{{ __($moduleLabels[$module] ?? $module) }}</th>
                            </tr>
                            @foreach ($perms as $permission)
                                <tr>
                                    <td>
                                        {{ __($permission->description ?? $permission->name) }}
                                        <br><small class="wh-muted"><code>{{ $permission->name }}</code></small>
                                    </td>
                                    @foreach ($roles as $role)
                                        @php
                                            $checked = in_array($permission->id, $rolePermissionsMap[$role->id] ?? [], true);
                                        @endphp
                                        <td>
                                            <input type="checkbox"
                                                   class="wh-checkbox js-perm-checkbox"
                                                   data-role-id="{{ $role->id }}"
                                                   name="matrix[{{ $role->id }}][]"
                                                   value="{{ $permission->id }}"
                                                   aria-label="{{ __($permission->description ?? $permission->name) }} — {{ __($role->label) }}"
                                                   @checked($checked)
                                                   @disabled(! has_permission('roles.edit'))>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (has_permission('roles.edit'))
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Save Permission Configuration') }}</button>
                </div>
            @endif
        </form>

        <p class="wh-subtle">{{ __('Data scope by unit: users assigned to "All units" view organization-wide data; unit-scoped users only view and act on their assigned unit.') }}</p>
    </section>

    @if (has_permission('roles.edit'))
        <div class="wh-modal" id="js-edit-role-modal" role="dialog" aria-modal="true" aria-labelledby="edit-role-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="edit-role-modal-title" class="wh-modal__title">{{ __('Edit Role') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_role_label" class="wh-required">{{ __('Role Name') }}</label>
                        <input id="edit_role_label" type="text" name="label" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter role name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="edit_role_description">{{ __('Description') }}</label>
                        <input id="edit_role_description" type="text" name="description" maxlength="255" autocomplete="off" placeholder="{{ __('Short role responsibility description (optional)') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Save Changes') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
