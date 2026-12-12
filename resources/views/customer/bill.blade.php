<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $restaurant->name }} | Your Bill</title>

    <link rel="stylesheet" href="{{ asset('css/dineqr/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/customer-ordering.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/restaurant-brand.css') }}">

<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>
</head>

<body class="dq-customer-page" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">

<x-dineqr.customer-app-header :restaurant="$restaurant"
    :back-url="route('customer.table.browse', ['token'=>$token,'step'=>'cart'])"
    :cart-url="route('customer.table.browse', ['token'=>$token,'step'=>'cart'])"
    :context-label="$table->name" :cart-page="true"/>
<main class="dq-landing">
    <section class="dq-bill-panel">

        <div class="dq-payment-notice">
            <x-dineqr.icon name="receipt"/>

            <div>
                <strong>{{ __('Full table bill') }}</strong>

                <p class="muted">
                    {{ __('Ask your waiter or cashier for secure access to the complete table bill, including staff orders.') }}
                </p>
            </div>
        </div>


        <h1>{{ __('Your bill') }}</h1>

        @if($orders->isEmpty())

            <div class="dq-empty-bill">

                <span class="dq-action-icon pastel-purple">
                    <x-dineqr.icon name="receipt"/>
                </span>

                <h3>{{ __('No orders found on this device') }}</h3>

                <p class="muted">
                    {{ __('Please contact your waiter to view the complete table bill.') }}
                </p>

                <a class="button"
                   href="{{ route('customer.table.browse', $token) }}">
                    {{ __('Browse Menu') }}
                </a>

            </div>

        @else

            <div class="dq-bill-total">

                <span class="muted">{{ __('Outstanding balance') }}</span>

                <strong>
                    {{ $currency }}
                    {{ number_format($remainingCents / 100, 2) }}
                </strong>

                <span class="status-pill {{ $remainingCents > 0
                    ? 'pastel-orange' : 'pastel-green' }}">

                    {{ $remainingCents > 0
                        ? 'Awaiting payment' : 'Settled' }}

                </span>

            </div>

            @foreach($orders as $order)

                <section class="dq-bill-order">

                    <strong>{{ $order->code }}</strong>

                    <p class="muted">
                        {{ __(ucfirst($order->status)) }}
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

                                <small class="muted">
                                    {{ $item->qty }} ×
                                    {{ number_format((float) $item->price, 2) }}
                                    {{ $currency }}
                                </small>

                            </div>

                            <strong class="dq-bill-product-price">
                                {{ number_format((float) $item->subtotal, 2) }}
                            </strong>

                        </div>

                    @endforeach

                </section>

            @endforeach

            <div class="dq-bill-line">
                <span>{{ __('Total') }}</span>
                <strong>
                    {{ number_format($totalCents / 100, 2) }}
                    {{ $currency }}
                </strong>
            </div>

            <div class="dq-bill-line">
                <span>{{ __('Paid amount') }}</span>
                <strong>
                    {{ number_format($paidCents / 100, 2) }}
                    {{ $currency }}
                </strong>
            </div>

            <div class="dq-payment-notice">

                <x-dineqr.icon name="wallet"/>

                <div>
                    <strong>{{ __('Pay at cashier') }}</strong>

                    <p class="muted">
                        {{ __('Please ask your waiter or cashier to settle your bill.') }}
                    </p>
                </div>

            </div>

            <p class="muted">
                {{ __('This page shows orders submitted from this browser during the selected table session. Ask your waiter for the complete table bill.') }}
            </p>

            <p class="muted">
                {{ __('Online payment is not enabled yet.') }}
            </p>

            <a class="button secondary"
               href="{{ route('customer.table.bill', $token) }}">
                {{ __('Refresh bill') }}
            </a>

        @endif

    </section>

    <footer class="dq-powered">
        {{ __('Powered by') }} <strong>DineQR.</strong>
    </footer>

</main>

</body>
</html>
