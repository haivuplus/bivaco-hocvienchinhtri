@extends('layouts.warehouse')

@section('title', __('Edit Receipt') . ' ' . $receipt->code)
@section('breadcrumb', __('GOODS RECEIPTS') . ' / ' . $receipt->code . ' / ' . __('EDIT'))
@section('page_title', __('Edit Unissued Receipt') . ': ' . $receipt->code)
@section('page_desc', __('Only receipts without downstream issues may be modified directly; all changes are logged.'))

@section('content')
    <section class="wh-card">
        <h2 class="wh-card__title">{{ __('Edit Receipt Form') }}</h2>
        @include('warehouse.receipts._form')
    </section>
@endsection
