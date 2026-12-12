@extends('layouts.dineqr')

@section('title', __('Order status').' | DineQR')

@section('content')
<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>


<link rel="stylesheet"
      href="{{ asset('css/dineqr/customer-ordering.css') }}">

<link rel="stylesheet"
      href="{{ asset('css/dineqr/restaurant-brand.css') }}">
<div class="auth-card">
    <div class="module-icon pastel-green">
        <x-dineqr.icon name="check"/>
    </div>

    <h1>{{ $order->status === 'cancelled'
        ? 'Order cancelled'
        : ($order->status === 'completed'
            ? 'Order completed'
            : 'Your order') }}</h1>

    <p class="muted">{{ $order->code }}</p>

    <x-dineqr.restaurant-brand
        :restaurant="$order->restaurant"
        class="dq-brand-centered"/>
    <p>{{ $order->table?->name }}</p>

    <span class="status-pill pastel-orange">
        {{ __(ucfirst($order->status)) }}
    </span>

    <hr>

    @foreach($order->items as $item)
        <div class="dq-bill-product">

            <x-dineqr.product-image
                :path="$item->product?->restaurant_id === $order->restaurant_id
                    ? $item->product?->image_path : null"
                :name="$item->name"/>

            <div class="dq-bill-product-info">
                <strong>{{ $item->name }}</strong>
                <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="true"/>
                <small class="muted">
                    {{ $item->qty }} × {{ $item->price }}
                </small>
            </div>

            <strong>{{ $item->subtotal }}</strong>

        </div>
    @endforeach

    <hr>

    <h2>{{ $order->currency }} {{ $order->total }}</h2>

    <p class="muted">
        Payment status: {{ __(ucfirst($order->payment_status)) }}
    </p>

    <h2>{{ __('Track your order') }}</h2>

    <x-dineqr.order-progress :order="$order"/>

    <div id="dq-customer-tracking"
         data-status="{{ $order->status }}"
         data-reference="{{ $order->public_id }}"

         @if($order->source === 'qr' && $order->token)

             data-menu-path="{{ route(
                 'customer.table.browse',
                 $order->token->token,
                 false
             ) }}"

         @endif
    >

        <p class="muted" id="dq-tracking-message">
            Order status updates automatically.
        </p>

        <button type="button"
                id="dq-refresh-order"
                class="secondary">
            Refresh status
        </button>

    </div>

    <script src="{{ asset('js/dineqr/customer-tracking.js') }}"
            defer></script>


    @if($order->source === 'qr' &&
        $order->token?->is_active &&
        !in_array($order->status, ['completed', 'cancelled'], true))
        <x-dineqr.customer-services :token="$order->token->token"/>
    @endif

    @if($order->token?->is_active)

        <div class="action-row">
            <a class="button secondary"
               href="{{ route('customer.table.browse', $order->token->token) }}">
                {{ __('Order more') }}
            </a>

            <a class="button"
               href="{{ route('customer.table.bill', $order->token->token) }}">
                {{ __('View Bill & Pay') }}
            </a>
        </div>

    @endif

    <x-dineqr.cart-completion :order="$order"/>

    <x-dineqr.customer-rating
        :order="$order"
        :rating="$rating ?? null"/>

</div>
@endsection
