<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="referrer" content="no-referrer">

    <title>{{ $restaurant->name }} | Table Bill</title>

    @foreach(['auth','customer-ordering','restaurant-brand','shared-bill'] as $sheet)
        <link rel="stylesheet"
              href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
    @endforeach


<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>
</head>

<body class="dq-customer-page" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">

<main class="dq-landing">

    <header class="dq-landing-header">

        <x-dineqr.restaurant-brand
            :restaurant="$restaurant"
            class="dq-brand-centered"/>

        <p>{{ $session->table?->name }}</p>

        <span class="dq-verified-bill">
            Verified table session
        </span>

    </header>

    <section class="dq-bill-panel">

        <h1>Your table bill</h1>

        <div class="dq-bill-total">

            <span class="muted">{{ __('Outstanding balance') }}</span>

            <strong>
                {{ $billing->money($remaining) }}
                {{ $currency }}
            </strong>

        </div>

        @forelse($orders as $order)

            <section class="dq-bill-order">

                <strong>{{ $order->code }}</strong>

                <p class="muted">
                    {{ ucfirst($order->source) }}
                    · {{ __(ucfirst($order->status)) }}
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
                                {{ $item->qty }} × {{ $item->price }}
                                {{ $currency }}
                            </small>

                        </div>

                        <strong>{{ $item->subtotal }}</strong>

                    </div>

                @endforeach

            </section>

        @empty

            <p class="muted">No orders in this table session.</p>

        @endforelse

        <div class="dq-bill-line">
            <span>{{ __('Total') }}</span>
            <strong>
                {{ $billing->money($total) }} {{ $currency }}
            </strong>
        </div>

        <div class="dq-bill-line">
            <span>{{ __('Paid') }}</span>
            <strong>
                {{ $billing->money($paid) }} {{ $currency }}
            </strong>
        </div>

        <div class="dq-bill-line">
            <strong>{{ __('Remaining') }}</strong>
            <strong>
                {{ $billing->money($remaining) }} {{ $currency }}
            </strong>
        </div>

        @if($remaining > 0)

            <div class="dq-payment-notice">

                <x-dineqr.icon name="wallet"/>

                <div>
                    <strong>{{ __('Pay at cashier') }}</strong>

                    <p class="muted">
                        Please ask restaurant staff to settle
                        your bill.
                    </p>
                </div>

            </div>

            <p class="muted">
                Online payments are not enabled.
            </p>

        @else

            <div class="dq-payment-notice">
                No outstanding balance.
            </div>

        @endif

        <button type="button"
                class="secondary"
                id="dq-refresh-shared-bill">
            {{ __('Refresh bill') }}
        </button>

    </section>

    <footer class="dq-powered">
        {{ __('Powered by') }} <strong>DineQR.</strong>
    </footer>

</main>

<script src="{{ asset('js/dineqr/shared-bill.js') }}"
        defer></script>

</body>
</html>
