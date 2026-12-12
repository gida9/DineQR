@extends('layouts.workspace')
@section('title', __('Live Orders').' | DineQR')

@section('content')

<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">

<h1>{{ __('Live Orders') }}</h1>
<p class="muted">{{ __('All customer and waiter orders.') }}</p>

<form method="GET" class="dq-filter-bar dq-live-order-filter">

    <input name="search"
           value="{{ request('search') }}"
           placeholder="{{ __('Order reference') }}"
           aria-label="{{ __('Order reference') }}" >

    <select name="status"
            aria-label="{{ __('Status') }}">
        <option value="">{{ __('All statuses') }}</option>

        @foreach(['pending','accepted','preparing','ready','served','completed','cancelled'] as $state)
            <option value="{{ $state }}" @selected(request('status') === $state)>
                {{ __(ucfirst($state)) }}
            </option>
        @endforeach
    </select>

    <select name="source"
            aria-label="{{ __('Source') }}">
        <option value="">{{ __('All sources') }}</option>

        @foreach(['qr','waiter','cashier','drive_thru'] as $source)
            <option value="{{ $source }}" @selected(request('source') === $source)>
                {{ __([
        'qr' => 'QR',
        'waiter' => 'Waiter',
        'cashier' => 'Cashier',
        'drive_thru' => 'Drive-Thru',
    ][$source] ?? $source) }}
            </option>
        @endforeach
    </select>

    <button>{{ __('Filter') }}</button>
</form>

<div class="dq-order-list">

@forelse($orders as $order)

    <article class="dq-finance-card">

        <div class="dq-order-heading">
            <strong>{{ $order->code }}</strong>
            <span class="status-pill pastel-purple">
                {{ __(ucfirst($order->status)) }}
            </span>
        </div>

        <p>
            {{ $order->table?->name ?? __('Takeaway') }}
            · {{ __([
        'qr' => 'QR',
        'waiter' => 'Waiter',
        'cashier' => 'Cashier',
        'drive_thru' => 'Drive-Thru',
    ][$order->source] ?? $order->source) }}
        </p>

        @if($order->waiter_name)
            <p>{{ __('Waiter') }}: {{ $order->waiter_name }}</p>
        @endif

        <p class="muted">{{ $order->created_at }}</p>

        <p>
            <a class="button secondary"
               href="{{ route('restaurants.orders.show', [
                   $restaurant->slug, $order->id
               ]) }}">
                {{ __('View order details') }}
            </a>
        </p>

        <details>
            <summary>{{ __('Order items') }}</summary>

            @foreach($order->items as $item)
                <p>
                    {{ $item->qty }} × {{ $item->name }}
                    — {{ $item->subtotal }}
                </p>
                <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="true"/>

            @endforeach
        </details>

        <p>
            <strong>{{ $order->total }} {{ $order->currency }}</strong>
            · {{ __(ucfirst($order->payment_status)) }}
        </p>

        @php
            $member = request()->attributes->get('restaurant_membership');
            $role = \App\Enums\RestaurantRole::tryFrom($member?->role ?? '');
        @endphp

        @if($order->session_id && $role?->allows('payments.manage'))
            <a class="button secondary"
               href="{{ route('restaurants.billing.show', [
                   $restaurant->slug, $order->session_id
               ]) }}">
                {{ __('View table bill') }}
            </a>
        @endif

    </article>

@empty
    <p class="muted">{{ __('No orders found.') }}</p>
@endforelse

</div>

{{ $orders->links() }}

@endsection
