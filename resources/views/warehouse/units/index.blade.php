@extends('layouts.warehouse')

@section('title', __('Units / Warehouses'))
@section('breadcrumb', __('UNITS / WAREHOUSES'))
@section('page_title', __('Units / Warehouses'))
@section('page_desc', __('Manage units, branches, warehouses, costing methods, and managers'))

@section('content')
    @if (has_permission('units.create'))
        <section class="wh-card">
            <div class="wh-card__head">
                <h2 class="wh-card__title">{{ __('Add New Unit / Warehouse') }}</h2>
                <div class="wh-table__actions">
                    @if (has_permission('departments.create'))
                        <button type="button"
                                class="wh-btn wh-btn--secondary wh-btn--sm js-open-modal"
                                data-modal-target="#js-create-department-modal">
                            + {{ __('Add Department') }}
                        </button>
                    @endif
                    @if (has_permission('unit_groups.create'))
                        <button type="button"
                                class="wh-btn wh-btn--secondary wh-btn--sm js-open-modal"
                                data-modal-target="#js-create-unit-group-modal">
                            + {{ __('Add Unit Group') }}
                        </button>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('units.store') }}">
                @csrf
                <div class="wh-form-grid wh-form-grid--3">
                    <div class="wh-field">
                        <label for="create_unit_code" class="wh-required">{{ __('Unit Code') }}</label>
                        <input id="create_unit_code" type="text" name="code" value="{{ old('code', $nextCode) }}" autocomplete="off" required>
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_name" class="wh-required">{{ __('Unit Name') }}</label>
                        <input id="create_unit_name" type="text" name="name" value="{{ old('name') }}" autocomplete="off" required placeholder="{{ __('Enter unit / warehouse name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_type" class="wh-required">{{ __('Unit Type') }}</label>
                        <select id="create_unit_type" name="type" required>
                            @foreach ($unitTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('type', 'warehouse') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_group_id">{{ __('Unit Group') }}</label>
                        <select id="create_unit_group_id"
                                name="unit_group_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.unit-groups') }}"
                                data-placeholder="{{ __('Select unit group') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('Select unit group') }}</option>
                            @foreach ($unitGroups as $group)
                                <option value="{{ $group->id }}" @selected((int) old('unit_group_id', $unitGroups->first()?->id) === $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_department_id">{{ __('Department') }}</label>
                        <select id="create_unit_department_id"
                                name="department_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.departments') }}"
                                data-placeholder="{{ __('Select department (optional)') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('Select department (optional)') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((int) old('department_id') === $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_manager">{{ __('Manager') }}</label>
                        <input id="create_unit_manager" type="text" name="manager_name" value="{{ old('manager_name') }}" placeholder="{{ __('Full name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_storekeeper">{{ __('Storekeeper') }}</label>
                        <input id="create_unit_storekeeper" type="text" name="storekeeper_name" maxlength="120" value="{{ old('storekeeper_name') }}" placeholder="{{ __('Full name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_department_head">{{ __('Department Head') }}</label>
                        <input id="create_unit_department_head" type="text" name="department_head_name" maxlength="120" value="{{ old('department_head_name') }}" placeholder="{{ __('Full name') }}">
                    </div>
                    <div class="wh-field">
                        <label for="create_unit_costing" class="wh-required">{{ __('Costing Method') }}</label>
                        <select id="create_unit_costing" name="costing_method" required>
                            @foreach ($costingMethods as $method)
                                <option value="{{ $method->value }}" @selected(old('costing_method', 'fifo') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <span class="wh-label">{{ __('Active Status') }}</span>
                        <input type="hidden" name="is_active" value="0">
                        <label class="wh-checkbox-label"><input type="checkbox" class="wh-checkbox" name="is_active" value="1" checked> <span>{{ __('Active') }}</span></label>
                    </div>
                </div>
                <div class="wh-actionbar">
                    <button type="submit" class="wh-btn">{{ __('Add Unit') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Unit / Warehouse List') }}</h2>

        <form method="GET" action="{{ route('units.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="unit_filter_search">{{ __('Search') }}</label>
                <input id="unit_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Code, name, manager...') }}">
            </div>
            <div class="wh-field">
                <label for="unit_filter_type">{{ __('Unit Type') }}</label>
                <select id="unit_filter_type" name="type">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($unitTypes as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="unit_filter_group_id">{{ __('Unit Group') }}</label>
                <select id="unit_filter_group_id"
                        name="unit_group_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.unit-groups') }}"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($filterUnitGroups as $group)
                        <option value="{{ $group->id }}" @selected((string) ($filters['unit_group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wh-field">
                <label for="unit_filter_department_id">{{ __('Department') }}</label>
                <select id="unit_filter_department_id"
                        name="department_id"
                        class="js-select2-ajax"
                        data-ajax-url="{{ route('lookups.departments') }}"
                        data-placeholder="{{ __('All') }}"
                        data-allow-clear="true">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($filterDepartments as $department)
                        <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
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
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Unit Name') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Unit Group') }}</th>
                        <th>{{ __('Department') }}</th>
                        <th>{{ __('Costing Method') }}</th>
                        <th>{{ __('Manager') }}</th>
                        <th>{{ __('Storekeeper') }}</th>
                        <th>{{ __('Department Head') }}</th>
                        <th class="wh-table__num">{{ __('Vouchers') }}</th>
                        <th class="wh-table__num">{{ __('Stock (Qty)') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $unit)
                        <tr>
                            <td><strong class="wh-code">{{ $unit->code }}</strong></td>
                            <td>{{ $unit->name }}</td>
                            <td>{{ $unit->type?->label() }}</td>
                            <td>{{ $unit->group?->name ?? '—' }}</td>
                            <td>{{ $unit->department?->name ?? '—' }}</td>
                            <td><span class="wh-tag wh-tag--blue">{{ $unit->costing_method?->label() }}</span></td>
                            <td>{{ $unit->manager_name ?: '—' }}</td>
                            <td>{{ $unit->storekeeper_name ?: '—' }}</td>
                            <td>{{ $unit->department_head_name ?: '—' }}</td>
                            <td class="wh-table__num">{{ $unit->receipts_count + $unit->issues_count }}</td>
                            <td class="wh-table__num">{{ format_qty($unit->total_stock_qty ?? 0) }}</td>
                            <td>
                                @if ($unit->is_active)
                                    <span class="wh-tag wh-tag--ok">{{ __('Managing') }}</span>
                                @else
                                    <span class="wh-tag wh-tag--bad">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('units.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-unit"
                                                data-action="{{ route('units.update', $unit) }}"
                                                data-code="{{ $unit->code }}"
                                                data-name="{{ $unit->name }}"
                                                data-type="{{ $unit->type?->value }}"
                                                data-group="{{ $unit->unit_group_id }}"
                                                data-group-name="{{ $unit->group?->name }}"
                                                data-department="{{ $unit->department_id }}"
                                                data-department-name="{{ $unit->department?->name }}"
                                                data-manager="{{ $unit->manager_name }}"
                                                data-storekeeper="{{ $unit->storekeeper_name }}"
                                                data-department-head="{{ $unit->department_head_name }}"
                                                data-costing="{{ $unit->costing_method?->value }}"
                                                data-active="{{ $unit->is_active ? 1 : 0 }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('units.delete'))
                                        <form method="POST" action="{{ route('units.destroy', $unit) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this unit?') }}">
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
                            <td colspan="13" class="wh-muted">{{ __('No units found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $units->firstItem() ?? 0, 'to' => $units->lastItem() ?? 0, 'total' => $units->total()]) }}</div>
            {{ $units->links() }}
        </div>
    </section>

    @if (has_permission(['unit_groups.view', 'unit_groups.create', 'unit_groups.edit', 'unit_groups.delete']))
        <section class="wh-card" id="unit-groups-section">
            <h2 class="wh-card__title">{{ __('Unit Groups') }}</h2>

            @if (has_permission('unit_groups.create'))
                <form method="POST" action="{{ route('unit-groups.store') }}" class="wh-filter-bar">
                    @csrf
                    <div class="wh-field">
                        <label for="inline_unit_group_name" class="wh-required">{{ __('Unit Group Name') }}</label>
                        <input id="inline_unit_group_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter unit group name') }}">
                    </div>
                    <div class="wh-field wh-field--actions">
                        <button type="submit" class="wh-btn">{{ __('Add Unit Group') }}</button>
                    </div>
                </form>
            @endif

            @if ($groupRecords)
                <div class="wh-table-scroll">
                    <table class="wh-table">
                        <thead>
                            <tr>
                                <th>{{ __('Unit Group Name') }}</th>
                                <th>{{ __('Slug') }}</th>
                                <th class="wh-table__num">{{ __('Unit Count') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($groupRecords as $group)
                                <tr>
                                    <td><strong>{{ $group->name }}</strong></td>
                                    <td><code class="wh-code">{{ $group->slug }}</code></td>
                                    <td class="wh-table__num">{{ format_qty($group->units_count) }}</td>
                                    <td>
                                        <div class="wh-table__actions">
                                            @if (has_permission('unit_groups.edit'))
                                                <button type="button"
                                                        class="wh-btn wh-btn--secondary wh-btn--sm js-edit-unit-group"
                                                        data-action="{{ route('unit-groups.update', $group) }}"
                                                        data-name="{{ $group->name }}">
                                                    {{ __('Edit') }}
                                                </button>
                                            @endif
                                            @if (has_permission('unit_groups.delete'))
                                                <form method="POST" action="{{ route('unit-groups.destroy', $group) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this unit group?') }}">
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
                                    <td colspan="4" class="wh-muted">{{ __('No unit groups found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="wh-pagination">
                    <div>{{ __('Showing :from–:to of :total', ['from' => $groupRecords->firstItem() ?? 0, 'to' => $groupRecords->lastItem() ?? 0, 'total' => $groupRecords->total()]) }}</div>
                    {{ $groupRecords->fragment('unit-groups-section')->links() }}
                </div>
            @endif
        </section>
    @endif

    <div class="wh-modal" id="js-edit-unit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-unit-modal-title">
        <div class="wh-modal__dialog">
            <div class="wh-modal__head">
                <h3 id="edit-unit-modal-title" class="wh-modal__title">{{ __('Edit Unit / Warehouse') }}</h3>
                <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <form method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="wh-form-grid wh-form-grid--2">
                    <div class="wh-field"><label for="edit_unit_code" class="wh-required">{{ __('Unit Code') }}</label><input id="edit_unit_code" type="text" name="code" autocomplete="off" required></div>
                    <div class="wh-field"><label for="edit_unit_name" class="wh-required">{{ __('Unit Name') }}</label><input id="edit_unit_name" type="text" name="name" autocomplete="off" required></div>
                    <div class="wh-field">
                        <label for="edit_unit_type" class="wh-required">{{ __('Unit Type') }}</label>
                        <select id="edit_unit_type" name="type" required>
                            @foreach ($unitTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="edit_unit_group_id">{{ __('Unit Group') }}</label>
                        <select id="edit_unit_group_id"
                                name="unit_group_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.unit-groups') }}"
                                data-placeholder="{{ __('Select unit group') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('Select unit group') }}</option>
                        </select>
                    </div>
                    <div class="wh-field">
                        <label for="edit_unit_department_id">{{ __('Department') }}</label>
                        <select id="edit_unit_department_id"
                                name="department_id"
                                class="js-select2-ajax"
                                data-ajax-url="{{ route('lookups.departments') }}"
                                data-placeholder="{{ __('Select department (optional)') }}"
                                data-allow-clear="true">
                            <option value="">{{ __('Select department (optional)') }}</option>
                        </select>
                    </div>
                    <div class="wh-field"><label for="edit_unit_manager">{{ __('Manager') }}</label><input id="edit_unit_manager" type="text" name="manager_name"></div>
                    <div class="wh-field"><label for="edit_unit_storekeeper">{{ __('Storekeeper') }}</label><input id="edit_unit_storekeeper" type="text" name="storekeeper_name" maxlength="120"></div>
                    <div class="wh-field"><label for="edit_unit_department_head">{{ __('Department Head') }}</label><input id="edit_unit_department_head" type="text" name="department_head_name" maxlength="120"></div>
                    <div class="wh-field">
                        <label for="edit_unit_costing" class="wh-required">{{ __('Costing Method') }}</label>
                        <select id="edit_unit_costing" name="costing_method" required>
                            @foreach ($costingMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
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

    @if (has_permission('unit_groups.create'))
        <div class="wh-modal" id="js-create-unit-group-modal" role="dialog" aria-modal="true" aria-labelledby="create-unit-group-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="create-unit-group-modal-title" class="wh-modal__title">{{ __('Add Unit Group') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="{{ route('unit-groups.store') }}" class="js-quick-unit-group-form">
                    @csrf
                    <div class="wh-field">
                        <label for="quick_unit_group_name" class="wh-required">{{ __('Unit Group Name') }}</label>
                        <input id="quick_unit_group_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter unit group name') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Add Unit Group') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (has_permission('unit_groups.edit'))
        <div class="wh-modal" id="js-edit-unit-group-modal" role="dialog" aria-modal="true" aria-labelledby="edit-unit-group-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="edit-unit-group-modal-title" class="wh-modal__title">{{ __('Edit Unit Group') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_unit_group_name" class="wh-required">{{ __('Unit Group Name') }}</label>
                        <input id="edit_unit_group_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter unit group name') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Save Changes') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (has_permission('departments.create'))
        <div class="wh-modal" id="js-create-department-modal" role="dialog" aria-modal="true" aria-labelledby="create-department-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="create-department-modal-title" class="wh-modal__title">{{ __('Add Department') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="{{ route('departments.store') }}" class="js-quick-department-form">
                    @csrf
                    <div class="wh-field">
                        <label for="quick_department_name" class="wh-required">{{ __('Department Name') }}</label>
                        <input id="quick_department_name" type="text" name="name" maxlength="150" autocomplete="off" required placeholder="{{ __('Enter department name') }}">
                    </div>
                    <div class="wh-actionbar">
                        <button type="submit" class="wh-btn">{{ __('Add Department') }}</button>
                        <button type="button" class="wh-btn wh-btn--secondary js-close-modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
