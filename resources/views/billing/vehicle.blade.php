@extends('layouts.workspace')
@section('title', 'Vehicle Invoice | DineQR')

@section('content')

@foreach(['billing','customer-ordering','restaurant-brand','drive-thru'] as $sheet)
    <link rel="stylesheet"
          href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
@endforeach

<a href="{{ route('restaurants.vehicle-bills.index', $restaurant->slug) }}">
    Back to vehicle bills
</a>

<div class="dq-bill-layout">

<section class="dq-finance-card">

    <x-dineqr.restaurant-brand :restaurant="$restaurant"/>

    <h1>Drive-Thru Invoice</h1>

    <div class="dq-vehicle-info">
        <x-dineqr.icon name="car"/>
        <div>
            <strong>{{ $order->car_type }}</strong>
            <p>{{ $order->car_color }}</p>
            <small>{{ $order->notes }}</small>
        </div>
    </div>

    <p>{{ $order->code }}</p>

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
        </div>
    @endforeach

    <div class="dq-bill-line">
        <span>{{ __('Total') }}</span>
        <strong>{{ $order->total }} {{ $order->currency }}</strong>
    </div>

    <div class="dq-bill-line">
        <span>{{ __('Paid') }}</span>
        <strong>{{ $order->paid_total }} {{ $order->currency }}</strong>
    </div>

    <div class="dq-bill-line">
        <strong>{{ __('Outstanding') }}</strong>
        <strong>{{ $money->money($remaining) }} {{ $order->currency }}</strong>
    </div>

    <h2>{{ __('Payment history') }}</h2>

    @forelse($order->payments as $payment)
        <div class="dq-bill-line">
            <span>{{ __(ucfirst($payment->method)) }}</span>
            <strong>{{ $payment->amount }} {{ $payment->currency }}</strong>
        </div>
        <small class="muted">{{ $payment->paid_at }}</small>
    @empty
        <p class="muted">No payments recorded.</p>
    @endforelse

    <button type="button" id="dq-print-bill" class="secondary">
        Print invoice
    </button>

</section>

<section class="dq-finance-card dq-payment-panel">

    <h2>{{ __('Payment') }}</h2>

    <p>Order status: {{ __(ucfirst($order->status)) }}</p>
    <p>Payment status: {{ __(ucfirst($order->payment_status)) }}</p>

    @if($remaining > 0 && in_array($order->status, ['ready','served'], true))

        <form method="POST"
              action="{{ route('restaurants.vehicle-bills.pay', [
                  $restaurant->slug, $order->id
              ]) }}">

            @csrf

            <input type="hidden" name="reference"
                   value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <label>{{ __('Amount') }}
                <input type="number" name="amount"
                       min="0.01" step="0.01"
                       max="{{ $money->money($remaining) }}"
                       value="{{ $money->money($remaining) }}"
                       required>
            </label>

            <label>{{ __('Payment method') }}
                <select name="method">
                    <option value="cash">{{ __('Cash received') }}</option>
                    <option value="card">{{ __('External card payment') }}</option>
                </select>
            </label>

            <label>{{ __('External reference') }}
                <input name="external_reference" maxlength="100">
            </label>

            <p class="muted">
                Record only payments already received.
            </p>

            <button>{{ __('Record payment') }}</button>

        </form>

    @endif

    @if($remaining === 0 && $order->status === 'served')

        <form method="POST"
              action="{{ route('restaurants.vehicle-bills.complete', [
                  $restaurant->slug, $order->id
              ]) }}">

            @csrf
            <button>Complete order</button>

        </form>

    @endif

</section>

</div>

<script src="{{ asset('js/dineqr/billing.js') }}" defer></script>

@endsection
