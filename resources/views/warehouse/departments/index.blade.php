@extends('layouts.warehouse')

@section('title', __('Departments'))
@section('breadcrumb', __('DEPARTMENTS'))
@section('page_title', __('Departments'))
@section('page_desc', __('Manage departments and their assigned warehouses'))

@section('content')
    @if (has_permission('departments.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Add New Department') }}</h2>
            <form method="POST" action="{{ route('departments.store') }}">
                @csrf
                <div class="wh-form-grid wh-form-grid--3">
                    <div class="wh-field">
                        <label for="create_department_code" class="wh-required">{{ __('Department Code') }}</label>
                        <input id="create_department_code" type="text" name="code" value="{{ old('code', $nextCode) }}" maxlength="30" autocomplete="off" required>
                    </div>
                    <div class="wh-field">
                        <label for="create_department_name" class="wh-required">{{ __('Department Name') }}</label>
                        <input id="create_department_name" type="text" name="name" value="{{ old('name') }}" maxlength="150" autocomplete="off" required placeholder="{{ __('Enter department name') }}">
                    </div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1" checked> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Add Department') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Department List') }}</h2>

        <form method="GET" action="{{ route('departments.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="department_filter_search">{{ __('Search') }}</label>
                <input id="department_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Code, department name...') }}">
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Department Name') }}</th>
                        <th>{{ __('Assigned Warehouses') }}</th>
                        <th class="wh-table__num">{{ __('Unit Count') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr>
                            <td><strong class="wh-code">{{ $department->code }}</strong></td>
                            <td><strong>{{ $department->name }}</strong></td>
                            <td>
                                @forelse ($department->units as $unit)
                                    <div>
                                        <span class="wh-code">{{ $unit->code }}</span> — {{ $unit->name }}
                                    </div>
                                @empty
                                    <span class="wh-muted">—</span>
                                @endforelse
                            </td>
                            <td class="wh-table__num">{{ format_qty($department->units_count) }}</td>
                            <td>
                                @if ($department->is_active)
                                    <span class="wh-tag wh-tag--ok">{{ __('Active') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--bad">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('departments.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-department"
                                                data-action="{{ route('departments.update', $department) }}"
                                                data-code="{{ $department->code }}"
                                                data-name="{{ $department->name }}"
                                                data-active="{{ $department->is_active ? 1 : 0 }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('departments.delete'))
                                        <form method="POST" action="{{ route('departments.destroy', $department) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this department?') }}">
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
                            <td colspan="6" class="wh-muted">{{ __('No departments found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $departments->firstItem() ?? 0, 'to' => $departments->lastItem() ?? 0, 'total' => $departments->total()]) }}</div>
            {{ $departments->links() }}
        </div>
    </section>

    @if (has_permission('departments.edit'))
        <div class="wh-modal" id="js-edit-department-modal" role="dialog" aria-modal="true" aria-labelledby="edit-department-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="edit-department-modal-title" class="wh-modal__title">{{ __('Edit Department') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_department_code" class="wh-required">{{ __('Department Code') }}</label>
                        <input id="edit_department_code" type="text" name="code" maxlength="30" autocomplete="off" required>
                    </div>
                    <div class="wh-field">
                        <label for="edit_department_name" class="wh-required">{{ __('Department Name') }}</label>
                        <input id="edit_department_name" type="text" name="name" maxlength="150" autocomplete="off" required placeholder="{{ __('Enter department name') }}">
                    </div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1"> <span>{{ __('Active') }}</span></label>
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
