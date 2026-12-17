@extends('layouts.warehouse')

@section('title', __('Units / Warehouses'))
@section('breadcrumb', __('UNITS / WAREHOUSES'))
@section('page_title', __('Units / Warehouses'))
@section('page_desc', __('Manage units, branches, warehouses, costing methods, and managers'))

@section('content')
    @if (has_permission('units.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Add New Unit / Warehouse') }}</h2>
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
                        <label for="create_unit_manager">{{ __('Manager') }}</label>
                        <input id="create_unit_manager" type="text" name="manager_name" value="{{ old('manager_name') }}" placeholder="{{ __('Full name') }}">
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
                        <th>{{ __('Costing Method') }}</th>
                        <th>{{ __('Manager') }}</th>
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
                            <td><span class="wh-tag wh-tag--blue">{{ $unit->costing_method?->label() }}</span></td>
                            <td>{{ $unit->manager_name ?: '—' }}</td>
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
                                                data-manager="{{ $unit->manager_name }}"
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
                            <td colspan="9" class="wh-muted">{{ __('No units found.') }}</td>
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
                    <div class="wh-field"><label for="edit_unit_manager">{{ __('Manager') }}</label><input id="edit_unit_manager" type="text" name="manager_name"></div>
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
@endsection
