@extends('layouts.station')

@section('content')

<h1>{{ isset($employee) ? __('Waiter Workspace') : __('Waiter Station') }}</h1>
<p class="muted">{{ __('Select a table and create an order.') }}</p>


<link rel="stylesheet"
      href="{{ asset('css/dineqr/customer-services.css') }}">

<section id="dq-service-board"
         class="dq-service-board"
         aria-live="polite"></section>

<form method="POST"
      id="customer-order"
      data-old-items="{{ json_encode(old('items', []),
          JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
      data-currency="{{ $restaurant->currency }}"
      action="{{ $orderUrl ?? route('stations.order', $code) }}">

    @csrf
    <input type="hidden" name="reference" value="{{ $reference }}">

    @foreach($errors->all() as $error)
        <p role="alert" class="dq-cart-error">{{ $error }}</p>
    @endforeach

    <h2>{{ __('Tables') }}</h2>

    <div class="dq-table-legend">
        <span class="dq-legend-available">{{ __('Available') }}</span>
        <span class="dq-legend-occupied">{{ __('Occupied') }}</span>
        <span class="dq-legend-reserved">{{ __('Reserved') }}</span>
    </div>

    <div class="dq-table-grid">

        @foreach($tables as $table)
            @php
                $reserved = $table->reserved_until &&
                    \Illuminate\Support\Carbon::parse(
                        $table->reserved_until
                    )->isFuture();

                $state = $table->sessions->isNotEmpty()
                    ? 'occupied'
                    : ($reserved ? 'reserved' : 'available');
            @endphp

            <label class="dq-table-choice dq-table-{{ $state }}"
                   data-live-table="{{ $table->id }}">

                <input type="radio" name="table_id"
                       value="{{ $table->id }}" required
                       @checked((string) old('table_id') === (string) $table->id)
                       @disabled($reserved)>

                <svg class="dq-table-illustration"
                     viewBox="0 0 90 80"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     aria-hidden="true">
                    <rect x="24" y="19" width="42" height="42" rx="10"/>
                    <rect x="33" y="4" width="24" height="10" rx="4"/>
                    <rect x="33" y="66" width="24" height="10" rx="4"/>
                    <rect x="9" y="28" width="10" height="24" rx="4"/>
                    <rect x="71" y="28" width="10" height="24" rx="4"/>
                </svg>

                <strong>{{ $table->name }}</strong>
                <small>{{ __(':count seats', ['count' => $table->capacity]) }}</small>
                <small data-table-status>{{ __(ucfirst($state)) }}</small>

            </label>
        @endforeach

    </div>

    <h2>{{ __('Menu') }}</h2>

    <input type="search" id="menu-search" placeholder="{{ __('Search menu') }}">

    <div class="customer-products">
        @foreach($products as $product)
            <article class="customer-product"
                     data-product="{{ $product->id }}"
                     data-price="{{ $product->price }}">

                @if($product->image_path)
                    <img class="dish-image"
                         src="{{ asset('storage/'.$product->image_path) }}"
                         alt="{{ app()->getLocale() === 'ar' ? ($product->name_ar ?: $product->name) : $product->name }}">
                @else
                    <div class="dish-image pastel-pink">
                        <x-dineqr.icon name="menu"/>
                    </div>
                @endif

                <div class="dish-body">
                    <h3>{{ app()->getLocale() === 'ar' ? ($product->name_ar ?: $product->name) : $product->name }}</h3>
                    <p>{{ $product->price }} {{ $restaurant->currency }}</p>

                    <x-dineqr.product-options :product="$product" :restaurant="$restaurant"/>
                </div>
            </article>
        @endforeach
    </div>

    <x-dineqr.smart-cart :restaurant="$restaurant"/>
<div id="order-inputs"></div>

    <section class="dq-station-card">
        <span id="cart-count">{{ __('Items') }}: 0</span>
        <h2 id="cart-total">0.00</h2>
        <button id="place-order" disabled>{{ __('Send to kitchen') }}</button>
    </section>
</form>


<div class="dq-waiter-toolbar">

    <h2>{{ __('Active orders') }}</h2>

    <button type="button"
            class="secondary"
            id="dq-waiter-sound"
            aria-pressed="false">
        {{ __('Enable ready notifications') }}
    </button>

</div>

<p class="muted" id="dq-waiter-connection">
    {{ __('Connecting...') }}
</p>

<div id="dq-waiter-orders"
     data-feed="{{ $feedUrl ?? route('stations.waiter-feed', $code) }}">

    @include('stations.waiter-orders')

</div>

@endsection

@push('scripts')
<script src="{{ asset('js/dineqr/customer-ordering.js').'?v=6.4' }}" defer></script>
<script src="{{ asset('js/dineqr/waiter-live.js') }}" defer></script>
@endpush
