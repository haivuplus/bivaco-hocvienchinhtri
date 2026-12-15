@extends('layouts.warehouse')

@section('title', __('Permissions'))
@section('breadcrumb', __('PERMISSIONS'))
@section('page_title', __('Permissions'))
@section('page_desc', __('Role permission matrix enforced by server-side Laravel middleware and unit scope'))

@section('content')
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
@endsection
