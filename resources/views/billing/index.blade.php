@extends('layouts.workspace')
@section('title', __('Cashier').' | DineQR')

@section('content')
<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">

<h1>{{ __('Cashier') }}</h1>
<p class="muted">{{ __('Manage open table bills and settlements.') }}</p>

<div class="dq-billing-grid">

@forelse($sessions as $session)

    @php
        $valid = $session->orders->where('status', '!=', 'cancelled');
        $total = $valid->sum(fn ($o) => $billing->cents($o->total));
        $paid = $valid->sum(fn ($o) => $billing->cents($o->paid_total));
        $currencies = $valid->pluck('currency')->unique();
    @endphp

    <article class="dq-finance-card">

        <span class="module-icon pastel-red">
            <x-dineqr.icon name="chair"/>
        </span>

        <h2>{{ $session->table?->name }}</h2>

        <p class="muted">{{ $valid->count() }} orders</p>

        @if($currencies->count() <= 1)
            <strong class="dq-money">
                {{ $billing->money(max(0, $total - $paid)) }}
                {{ $currencies->first() ?: $restaurant->currency }}
            </strong>
        @else
            <p>Mixed currencies — review required</p>
        @endif

        <a class="button"
           href="{{ route('restaurants.billing.show', [
               $restaurant->slug, $session->id
           ]) }}">
            {{ __('View bill') }}
        </a>

    </article>

@empty
    <p class="muted">{{ __('No open table sessions.') }}</p>
@endforelse

</div>

{{ $sessions->links() }}

@endsection
