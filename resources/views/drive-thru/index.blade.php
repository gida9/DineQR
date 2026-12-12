@extends('layouts.workspace')

@section('title', __('Drive-Thru').' | DineQR')

@section('content')

<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">
<link rel="stylesheet" href="{{ asset('css/dineqr/drive-thru.css') }}">

<h1>{{ __('Drive-Thru') }}</h1>
<p class="muted">{{ __('Manage vehicle orders and collection.') }}</p>

<div class="stats-grid dq-compact-kpis">
    @foreach($counts as $label => $count)
        <article class="stat-card">
            <div class="kpi-icon pastel-blue">
                <x-dineqr.icon name="car"/>
            </div>
            <span>{{ __($label) }}</span>
            <strong>{{ $count }}</strong>
        </article>
    @endforeach
</div>

<section class="panel">

    <h2>{{ __('Drive-Thru access') }}</h2>

    <form class="dq-drive-create-inline" method="POST"
          action="{{ route('restaurants.drive-thru.generate', $restaurant->slug) }}">

        @csrf

        <label>{{ __('Location name') }}<input name="name" maxlength="100" required
                   placeholder="{{ __('Main entrance') }}">
        </label>

        <button>{{ __('Create QR code') }}</button>
    </form>

    
<div class="dq-drive-links dq-admin-table-grid">

    @forelse($links as $link)

        @php
            $expired = $link->expires_at &&
                \Illuminate\Support\Carbon::parse(
                    $link->expires_at
                )->isPast();

            $active = $link->is_active && !$expired;
        @endphp

        <article class="panel dq-admin-table-card dq-drive-card">

            <div class="dq-qr-card-header">

                <div class="module-icon {{ $active
                    ? 'pastel-green'
                    : 'pastel-red' }}">

                    <x-dineqr.icon name="car"/>

                </div>

                <div class="dq-qr-card-meta">

                    <h2>{{ $link->name }}</h2>

                    <p class="muted">
                        {{ __('Drive-Thru') }}
                    </p>

                </div>

                <span class="status-pill {{ $active
                    ? 'pastel-green'
                    : 'pastel-red' }}">

                    {{ __($active
                        ? 'Active'
                        : ($expired ? 'Expired' : 'Disabled')) }}

                </span>

            </div>

            @if($active)

                <img class="table-qr-image"
                     src="{{ route(
                        'restaurants.drive-thru.qr',
                        [$restaurant->slug, $link->id]
                     ) }}"
                     alt="{{ __('Drive-Thru QR') }}">

                <label>{{ __('Customer menu URL') }}</label>

                <input readonly
                       aria-label="{{ __('Customer menu URL') }}"
                       value="{{ route(
                           'drive-thru.menu', $link->token
                       ) }}">

                <div class="action-row">

                    <a class="button secondary"
                       href="{{ route(
                           'restaurants.drive-thru.qr',
                           [
                               $restaurant->slug,
                               $link->id,
                               'download' => 1
                           ]
                       ) }}">

                        {{ __('Download QR') }}

                    </a>

                    @if($restaurant->menu_published)

                        <a class="button"
                           href="{{ route(
                               'drive-thru.menu', $link->token
                           ) }}"
                           target="_blank"
                           rel="noopener">

                            {{ __('Open menu') }}

                        </a>

                    @else

                        <a class="button secondary dq-publish-warning"
                           href="{{ route(
                               'restaurants.builder.edit',
                               $restaurant->slug
                           ) }}">

                            {{ __('Publish menu first') }}

                        </a>

                    @endif

                </div>

                <div class="action-row dq-drive-secondary-actions">

                    <form method="POST"
                          action="{{ route(
                              'restaurants.drive-thru.disable',
                              [$restaurant->slug, $link->id]
                          ) }}">

                        @csrf

                        <button class="secondary">
                            {{ __('Disable link') }}
                        </button>

                    </form>

                </div>

            @endif

        </article>

    @empty

        <div class="empty-state dq-qr-empty">

            <div class="module-icon pastel-blue">
                <x-dineqr.icon name="car"/>
            </div>

            <h3>{{ __('No Drive-Thru links yet.') }}</h3>

        </div>

    @endforelse

</div>

</section>

<h2>{{ __('Vehicle orders') }}</h2>

<div class="dq-order-list">

@forelse($orders as $order)

    <article class="dq-finance-card">

        <div class="dq-order-heading">
            <strong>{{ $order->code }}</strong>

            <span class="status-pill {{ $order->status === 'ready'
                ? 'pastel-green' : 'pastel-orange' }}">
                {{ __(ucfirst($order->status)) }}
            </span>
        </div>

        <div class="dq-vehicle-info">
            <x-dineqr.icon name="car"/>
            <div>
                <strong>{{ $order->car_type }}</strong>
                <p>{{ $order->car_color }}</p>
                <small>{{ $order->notes }}</small>
            </div>
        </div>

        @foreach($order->items as $item)
            <p>{{ $item->qty }} × {{ $item->name }}</p>
            <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="false"/>
        @endforeach

        <strong>{{ $order->total }} {{ $order->currency }}</strong>

        <p>{{ __('Payment') }}: {{ __(ucfirst($order->payment_status)) }}</p>

        @php
            $member = request()->attributes->get('restaurant_membership');
            $role = \App\Enums\RestaurantRole::tryFrom($member?->role ?? '');
        @endphp

        @if($role?->allows('payments.manage'))
            <a class="button secondary"
               href="{{ route('restaurants.vehicle-bills.show', [
                   $restaurant->slug, $order->id
               ]) }}">{{ __('View invoice') }}</a>
        @endif

        @if($order->status === 'ready')
            <form method="POST"
                  action="{{ route('restaurants.drive-thru.collect', [
                      $restaurant->slug, $order->id
                  ]) }}">
                @csrf
                <button>{{ __('Mark collected') }}</button>
            </form>
        @endif

    </article>

@empty

    <p class="muted">{{ __('No vehicle orders yet.') }}</p>

@endforelse

</div>

{{ $orders->links() }}

@endsection
