@extends('layouts.workspace')
@section('title', __('Vehicle Bills').' | DineQR')

@section('content')
<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">

<h1>{{ __('Vehicle Bills') }}</h1>
<p class="muted">{{ __('Drive-Thru invoices and payments.') }}</p>

<div class="dq-billing-grid">
    @forelse($orders as $order)
        <article class="dq-finance-card">
            <span class="module-icon pastel-blue">
                <x-dineqr.icon name="car"/>
            </span>

            <h2>{{ $order->car_type }}</h2>
            <p>{{ $order->car_color }}</p>
            <p class="muted">{{ $order->code }}</p>

            <strong class="dq-money">
                {{ $order->total }} {{ $order->currency }}
            </strong>

            <p>{{ __(ucfirst($order->status)) }}</p>

            <span class="status-pill {{ $order->payment_status === 'paid'
                ? 'pastel-green' : 'pastel-orange' }}">
                {{ __(ucfirst($order->payment_status)) }}
            </span>

            <p>
                <a class="button"
                   href="{{ route('restaurants.vehicle-bills.show', [
                       $restaurant->slug, $order->id
                   ]) }}">
                    {{ __('View invoice') }}
                </a>
            </p>
        </article>
    @empty
        <p class="muted">{{ __('No vehicle bills.') }}</p>
    @endforelse
</div>

{{ $orders->links() }}

@endsection
