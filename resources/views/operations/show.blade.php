@extends('layouts.workspace')

@section('title', 'Order Details | DineQR')

@section('content')

@foreach(['billing','customer-ordering','restaurant-brand','stations'] as $sheet)
    <link rel="stylesheet"
          href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
@endforeach

<a href="{{ route('restaurants.orders.index', $restaurant->slug) }}">
    Back to orders
</a>

<div class="dq-bill-layout">

<section class="dq-finance-card">

    <x-dineqr.restaurant-brand :restaurant="$restaurant"/>

    <h1>{{ $order->code }}</h1>

    <span class="status-pill pastel-purple">
        {{ __(ucfirst($order->status)) }}
    </span>

    <p>Source: {{ ucfirst($order->source) }}</p>

    @if($order->table)
        <p>Table: {{ $order->table->name }}</p>
        <p>Table code: {{ $order->table->code }}</p>
    @endif

    @if($order->waiter_name)
        <p>Waiter: {{ $order->waiter_name }}</p>
    @endif

    @if($order->source === 'drive_thru')
        <p>{{ $order->car_type }} — {{ $order->car_color }}</p>
    @endif

    @foreach($order->items as $item)

        <div class="dq-bill-product">

            <x-dineqr.product-image
                :path="$item->product?->restaurant_id === $order->restaurant_id
                    ? $item->product?->image_path : null"
                :name="$item->name"/>

            <div class="dq-bill-product-info">
                <strong>{{ $item->qty }} × {{ $item->name }}</strong>
                <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="true"/>
                
            </div>

            <strong>{{ $item->subtotal }}</strong>

        </div>

    @endforeach

    <div class="dq-bill-line">
        <strong>{{ __('Total') }}</strong>
        <strong>{{ $order->total }} {{ $order->currency }}</strong>
    </div>

    <div class="dq-bill-line">
        <span>Payment status</span>
        <strong>{{ __(ucfirst($order->payment_status)) }}</strong>
    </div>

</section>

<section class="dq-finance-card dq-payment-panel">

    @php
        $member = request()->attributes->get('restaurant_membership');
        $role = \App\Enums\RestaurantRole::tryFrom($member?->role ?? '');

        $next = match($order->status) {
            'pending' => 'accepted',
            'accepted' => 'preparing',
            'preparing' => 'ready',
            'ready' => 'served',
            default => null,
        };
    @endphp

    <h2>Order management</h2>

    @if($role?->allows('orders.manage') && $next)

        <form method="POST"
              action="{{ route('restaurants.orders.manage', [
                  $restaurant->slug, $order->id
              ]) }}">

            @csrf

            <input type="hidden"
                   name="status"
                   value="{{ $next }}">

            <button>Mark {{ $next }}</button>

        </form>

        @if($order->payment_status === 'unpaid' &&
            (float) $order->paid_total === 0.0)

            <details class="dq-cancellation-panel">

                <summary>{{ __('Cancel order') }}</summary>

                <form method="POST"
                      action="{{ route('restaurants.orders.manage', [
                          $restaurant->slug, $order->id
                      ]) }}">

                    @csrf

                    <input type="hidden"
                           name="status"
                           value="cancelled">

                    <label>{{ __('Cancellation reason') }}

                        <textarea name="reason"
                                  maxlength="500"
                                  required></textarea>

                    </label>

                    <button class="dq-danger-button">
                        Confirm cancellation
                    </button>

                </form>

            </details>

        @endif

    @endif

    <h2>Activity history</h2>

    @forelse($history as $event)

        <article class="dq-history-event">

            <strong>{{ ucfirst($event->to_status) }}</strong>

            <p class="muted">
                {{ $event->actor_name ?: ucfirst($event->actor_type) }}
            </p>

            @if($event->reason)
                <p>{{ $event->reason }}</p>
            @endif

            <small class="muted">{{ $event->created_at }}</small>

        </article>

    @empty

        <p class="muted">No activity recorded.</p>

    @endforelse

</section>

</div>

@endsection
