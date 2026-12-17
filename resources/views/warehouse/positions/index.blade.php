@extends('layouts.warehouse')

@section('title', __('Positions'))
@section('breadcrumb', __('POSITIONS'))
@section('page_title', __('Positions'))
@section('page_desc', __('Manage staff job positions and titles'))

@section('content')
    @if (has_permission('positions.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Add New Position') }}</h2>
            <form method="POST" action="{{ route('positions.store') }}" class="wh-filter-bar">
                @csrf
                <div class="wh-field">
                    <label for="create_position_name" class="wh-required">{{ __('Position Name') }}</label>
                    <input id="create_position_name" type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter position name') }}">
                </div>
                <div class="wh-field wh-field--actions">
                    <button type="submit" class="wh-btn">{{ __('Add Position') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Position List') }}</h2>

        <form method="GET" action="{{ route('positions.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="position_filter_search">{{ __('Search') }}</label>
                <input id="position_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Position name, slug...') }}">
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Position Name') }}</th>
                        <th>{{ __('Slug') }}</th>
                        <th class="wh-table__num">{{ __('User Count') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($positions as $position)
                        <tr>
                            <td><strong>{{ $position->name }}</strong></td>
                            <td><code class="wh-code">{{ $position->slug }}</code></td>
                            <td class="wh-table__num">{{ format_qty($position->users_count) }}</td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('positions.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-position"
                                                data-action="{{ route('positions.update', $position) }}"
                                                data-name="{{ $position->name }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('positions.delete'))
                                        <form method="POST" action="{{ route('positions.destroy', $position) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this position?') }}">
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
                            <td colspan="4" class="wh-muted">{{ __('No positions found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $positions->firstItem() ?? 0, 'to' => $positions->lastItem() ?? 0, 'total' => $positions->total()]) }}</div>
            {{ $positions->links() }}
        </div>
    </section>

    @if (has_permission('positions.edit'))
        <div class="wh-modal" id="js-edit-position-modal" role="dialog" aria-modal="true" aria-labelledby="edit-position-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="edit-position-modal-title" class="wh-modal__title">{{ __('Edit Position') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_position_name" class="wh-required">{{ __('Position Name') }}</label>
                        <input id="edit_position_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter position name') }}">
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
