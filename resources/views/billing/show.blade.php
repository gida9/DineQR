@extends('layouts.workspace')
@section('title', __('Table Bill').' | DineQR')

@section('content')

<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">
<link rel="stylesheet" href="{{ asset('css/dineqr/customer-ordering.css') }}">
<link rel="stylesheet" href="{{ asset('css/dineqr/restaurant-brand.css') }}">

<a href="{{ route('restaurants.billing.index', $restaurant->slug) }}">
    {{ __('Back to cashier') }}
</a>

<div class="dq-bill-layout">

<section class="dq-finance-card">

    <x-dineqr.restaurant-brand :restaurant="$restaurant"/>

    <h1>{{ __(':table — Bill', ['table' => $session->table?->name]) }}</h1>
    <p class="muted">{{ __('Session #:id', ['id' => $session->id]) }}</p>

    @foreach($orders as $order)

        <h3>{{ $order->code }}</h3>

        <p class="muted">
            {{ __(ucfirst($order->source)) }}
            · {{ __(ucfirst($order->status)) }}
            @if($order->waiter_name)
                · {{ $order->waiter_name }}
            @endif
        </p>

        @foreach($order->items as $item)

            <div class="dq-bill-product">

                <x-dineqr.product-image
                    :path="$item->product?->restaurant_id === $order->restaurant_id
                        ? $item->product?->image_path : null"
                    :name="$item->name"/>

                <div class="dq-bill-product-info">
                    <strong>{{ $item->name }}</strong>
                    <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="true"/>
                    <small>{{ $item->qty }} × {{ $item->price }}</small>
                </div>

                <strong>{{ $item->subtotal }}</strong>

                @php
                    $paidUnits = (int) ($paidItemUnits[$item->id] ?? 0);
                    $availableUnits = max(0, (int) $item->qty - $paidUnits);
                    $unitPriceCents = (int) round((float) $item->price * 100);
                @endphp

                <div class="dq-item-payment-control"
                     data-dq-item-control
                     data-unit-price-cents="{{ $unitPriceCents }}"
                     data-available-units="{{ $availableUnits }}">

                    <label class="dq-item-payment-check">
                        <input
                            type="checkbox"
                            form="dq-payment-form"
                            name="items[{{ $item->id }}][order_item_id]"
                            value="{{ $item->id }}"
                            data-dq-item-check
                            disabled
                            {{ $availableUnits < 1 ? 'disabled' : '' }}>
                        <span>{{ __('Select for item payment') }}</span>
                    </label>

                    <label class="dq-item-payment-quantity">
                        {{ __('Quantity') }}
                        <input
                            type="number"
                            form="dq-payment-form"
                            name="items[{{ $item->id }}][quantity]"
                            min="1"
                            max="{{ max(1, $availableUnits) }}"
                            value="1"
                            data-dq-item-quantity
                            disabled>
                    </label>

                    <small class="dq-item-payment-status">
                        {{ __(':paid paid · :available available · :total total', [
                            'paid' => $paidUnits,
                            'available' => $availableUnits,
                            'total' => $item->qty,
                        ]) }}
                    </small>
                </div>

            </div>

        @endforeach

    @endforeach

    <div class="dq-bill-line">
        <span>{{ __('Total') }}</span>
        <strong>{{ $billing->money($total) }} {{ $currency }}</strong>
    </div>

    <div class="dq-bill-line">
        <span>{{ __('Paid') }}</span>
        <strong>{{ $billing->money($paid) }} {{ $currency }}</strong>
    </div>

    <div class="dq-bill-line">
        <strong>{{ __('Outstanding') }}</strong>
        <strong>{{ $billing->money($remaining) }} {{ $currency }}</strong>
    </div>

    <button type="button" id="dq-print-bill" class="secondary">
        {{ __('Print bill') }}
    </button>

</section>

<section class="dq-finance-card dq-payment-panel">

    <h2>{{ __('Record payment') }}</h2>

    @if($session->status === 'open')

        <div class="dq-share-bill-panel">

            <h3>{{ __('Share table bill') }}</h3>

            <p class="muted">
                {{ __('Share this temporary link only with current diners at this table. Valid for 10 minutes.') }}
            </p>

            <input readonly
                   id="dq-shared-bill-link"
                   value="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute(
                       'customer.shared-bill.unlock',
                       now()->addMinutes(10),
                       [
                           'restaurant' => $restaurant->slug,
                           'session' => $session->id
                       ]
                   ) }}">

            <button type="button"
                    id="dq-copy-bill-link"
                    class="secondary">
                {{ __('Copy customer bill link') }}
            </button>

            <small id="dq-bill-copy-message"
                   role="status"></small>

        </div>

        <link rel="stylesheet"
              href="{{ asset('css/dineqr/shared-bill.css') }}">

        <script src="{{ asset('js/dineqr/shared-bill.js') }}"
                defer></script>

    @endif

    <p class="dq-money">
        {{ $billing->money($remaining) }} {{ $currency }}
    </p>

    @include('billing.fixed-shares')
    @if($session->status === 'open' && $remaining > 0 && $canSettle && $shares->isEmpty())

        <form method="POST"
              id="dq-payment-form"
              action="{{ route('restaurants.billing.pay', [
                  $restaurant->slug, $session->id
              ]) }}">

            @csrf

            <input type="hidden" name="reference"
                   value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <label>{{ __('Payment method') }}
                <select name="method" required>
                    <option value="cash">{{ __('Cash received') }}</option>
                    <option value="card">{{ __('External card payment') }}</option>
                </select>
            </label>

            <label>{{ __('Payment mode') }}
                <select name="mode" id="dq-payment-mode" required>
                    <option value="full">{{ __('Full payment') }}</option>
                    <option value="partial">{{ __('Partial payment') }}</option>
                    <option value="items">{{ __('Pay selected items') }}</option>

                </select>
            </label>

            <label id="dq-amount-field" hidden>
                {{ __('Amount') }}
                <input type="number" name="amount"
                       min="0.01" step="0.01" disabled>
            </label>

            <label id="dq-parts-field" hidden>
                {{ __('Divide remaining balance by') }}
                <input type="number" name="parts"
                       min="2" max="20" value="2" disabled>
            </label>

            <p id="dq-items-payment-preview"
               class="dq-items-payment-preview"
               data-currency="{{ $currency }}"
               hidden>
                {{ __('Selected items total:') }}
                <strong id="dq-items-payment-total">0.00</strong>
                {{ $currency }}
            </p>

            <label>{{ __('External transaction reference') }}
                <input name="external_reference" maxlength="100">
            </label>

            <p class="muted">
                {{ __('Record only funds already received. This does not process an online card payment.') }}
            </p>

            <button>{{ __('Record payment') }}</button>

        </form>

    @elseif(!$canSettle && $remaining > 0)

        <p>{{ __('All orders must be served before settlement.') }}</p>

    @endif

    @if($session->status === 'open' && $remaining === 0 && ($canSettle || $orders->isEmpty()))

        <form method="POST"
              action="{{ route('restaurants.billing.close', [
                  $restaurant->slug, $session->id
              ]) }}">

            @csrf
            <button>{{ __('Close session & release table') }}</button>

        </form>

    @endif

    @if($session->status === 'closed')
        <span class="status-pill pastel-green">{{ __('Session closed') }}</span>
    @endif

</section>

</div>

<script src="{{ asset('js/dineqr/billing.js') }}" defer></script>

@endsection
