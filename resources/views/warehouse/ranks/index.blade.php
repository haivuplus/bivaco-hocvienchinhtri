@extends('layouts.warehouse')

@section('title', __('Ranks'))
@section('breadcrumb', __('RANKS'))
@section('page_title', __('Ranks'))
@section('page_desc', __('Manage military and staff ranks'))

@section('content')
    @if (has_permission('ranks.create'))
        <section class="wh-card">
            <h2 class="wh-card__title">{{ __('Add New Rank') }}</h2>
            <form method="POST" action="{{ route('ranks.store') }}" class="wh-filter-bar">
                @csrf
                <div class="wh-field">
                    <label for="create_rank_name" class="wh-required">{{ __('Rank Name') }}</label>
                    <input id="create_rank_name" type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter rank name') }}">
                </div>
                <div class="wh-field wh-field--actions">
                    <button type="submit" class="wh-btn">{{ __('Add Rank') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Rank List') }}</h2>

        <form method="GET" action="{{ route('ranks.index') }}" class="wh-filter-bar">
            <div class="wh-field">
                <label for="rank_filter_search">{{ __('Search') }}</label>
                <input id="rank_filter_search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Rank name, slug...') }}">
            </div>
            <div class="wh-field wh-field--actions">
                <button type="submit" class="wh-btn wh-btn--secondary">{{ __('Filter') }}</button>
            </div>
        </form>

        <div class="wh-table-scroll">
            <table class="wh-table">
                <thead>
                    <tr>
                        <th>{{ __('Rank Name') }}</th>
                        <th>{{ __('Slug') }}</th>
                        <th class="wh-table__num">{{ __('User Count') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ranks as $rank)
                        <tr>
                            <td><strong>{{ $rank->name }}</strong></td>
                            <td><code class="wh-code">{{ $rank->slug }}</code></td>
                            <td class="wh-table__num">{{ format_qty($rank->users_count) }}</td>
                            <td>
                                <div class="wh-table__actions">
                                    @if (has_permission('ranks.edit'))
                                        <button type="button"
                                                class="wh-btn wh-btn--secondary wh-btn--sm js-edit-rank"
                                                data-action="{{ route('ranks.update', $rank) }}"
                                                data-name="{{ $rank->name }}">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                    @if (has_permission('ranks.delete'))
                                        <form method="POST" action="{{ route('ranks.destroy', $rank) }}" class="wh-inline-form js-confirm-submit" data-confirm="{{ __('Delete this rank?') }}">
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
                            <td colspan="4" class="wh-muted">{{ __('No ranks found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="wh-pagination">
            <div>{{ __('Showing :from–:to of :total', ['from' => $ranks->firstItem() ?? 0, 'to' => $ranks->lastItem() ?? 0, 'total' => $ranks->total()]) }}</div>
            {{ $ranks->links() }}
        </div>
    </section>

    @if (has_permission('ranks.edit'))
        <div class="wh-modal" id="js-edit-rank-modal" role="dialog" aria-modal="true" aria-labelledby="edit-rank-modal-title">
            <div class="wh-modal__dialog wh-modal__dialog--sm">
                <div class="wh-modal__head">
                    <h3 id="edit-rank-modal-title" class="wh-modal__title">{{ __('Edit Rank') }}</h3>
                    <button type="button" class="wh-modal__close js-close-modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <form method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="wh-field">
                        <label for="edit_rank_name" class="wh-required">{{ __('Rank Name') }}</label>
                        <input id="edit_rank_name" type="text" name="name" maxlength="120" autocomplete="off" required placeholder="{{ __('Enter rank name') }}">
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
