<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
              dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">

    <title>{{ $restaurant->name }} | Drive-Thru</title>

    @foreach(['auth', 'customer-ordering', 'restaurant-brand', 'drive-thru'] as $sheet)
        <link rel="stylesheet"
              href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
    @endforeach

<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>
</head>

@php($cartPage = request()->query('step') === 'cart')
<body class="{{ $cartPage ? 'dq-cart-page' : 'dq-menu-page' }} dq-app-ordering" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">
<x-dineqr.customer-app-header :restaurant="$restaurant"
    :back-url="$cartPage ? route('drive-thru.menu', $token) : route('customer.menu', $restaurant->slug)"
    :cart-url="route('drive-thru.menu', ['token' => $token, 'step' => 'cart'])" :context-label="__('Drive-Thru')" :cart-page="$cartPage"/>


<main class="customer-content">

    <h1>{{ $cartPage ? __('Your cart') : __('Drive-Thru Menu') }}</h1>
    

    @foreach($errors->all() as $error)
        <p>{{ $error }}</p>
    @endforeach

    @unless($cartPage)
    <nav class="customer-categories">
            @foreach($categories as $category)
                <a href="#drive-category-{{ $category->id }}">
                    {{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}
                </a>
            @endforeach
        </nav>
    <input type="search" id="menu-search" placeholder="{{ __('Search menu') }}">
    @endunless

    <form method="POST"
          id="customer-order"
          data-persist-cart="true"
          data-cart-step="{{ $cartPage ? 'cart' : 'menu' }}"
          data-cart-url="{{ route('drive-thru.menu', ['token' => $token, 'step' => 'cart']) }}"
          data-currency="{{ $restaurant->currency }}"
          action="{{ route('drive-thru.order', $token) }}">

        @csrf

        <input type="hidden" name="reference"
               value="{{ $reference }}">

        @if($cartPage)
<section class="dq-vehicle-panel">

            <h2>{{ __('Vehicle information') }}</h2>

            <label>{{ __('Car model') }}
                <input name="car_type" maxlength="80"
                       value="{{ old('car_type') }}"
                       placeholder="Toyota Camry" required>
            </label>

            <label>{{ __('Car color') }}
                <select name="car_color" required>
                    <option value="">{{ __('Select color') }}</option>

                    @foreach(['White','Black','Silver','Gray','Red','Blue','Brown','Other'] as $color)
                        <option value="{{ $color }}"
                            @selected(old('car_color') === $color)>
                            {{ __($color) }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>{{ __('Vehicle reference — optional') }}
                <input name="vehicle_reference"
                       maxlength="30"
                       value="{{ old('vehicle_reference') }}"
                       placeholder="{{ __('Last plate digits') }}">
            </label>

        </section>
@endif

        

        @foreach($categories as $category)

            <section id="drive-category-{{ $category->id }}" @if($cartPage) hidden @endif>

                <h2>{{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}</h2>

                <div class="customer-products">

                    @foreach($category->products as $product)

                        <x-dineqr.menu-dish :product="$product" :restaurant="$restaurant"/>

                    @endforeach

                </div>

            </section>

        @endforeach

        <x-dineqr.smart-cart :restaurant="$restaurant" :hide-panel="!$cartPage"/>
<div id="order-inputs"></div>

        <div class="dq-cart-tools" @unless($cartPage) hidden @endunless>

            <p class="muted">
                {{ __('Your cart is saved in this browser tab.') }}
            </p>

            <button type="button"
                    class="secondary"
                    id="dq-clear-cart">
                {{ __('Clear cart') }}
            </button>

        </div>

        <div class="customer-cart" @if(!$cartPage) hidden @endif>
            <div>
                <span id="cart-count">{{ __('Items') }}: 0</span>
                <strong id="cart-total">0.00</strong>
            </div>

            <button id="place-order" disabled>
                {{ $cartPage ? __('Confirm order') : __('View cart') }}
            </button>
        </div>

    </form>

</main>

<script src="{{ asset('js/dineqr/customer-ordering.js').'?v=8-foundation' }}" defer></script>

</body>
</html>
