<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
              dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $restaurant->name }} | DineQR</title>
    <link rel="stylesheet" href="{{ asset('css/dineqr/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/customer-ordering.css') }}">
    <link rel="stylesheet"
          href="{{ asset('css/dineqr/restaurant-brand.css') }}">

<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>
</head>
@php($cartPage = request()->query('step') === 'cart')
<body class="{{ $cartPage ? 'dq-cart-page' : 'dq-menu-page' }} dq-app-ordering" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">
<x-dineqr.customer-app-header :restaurant="$restaurant"
    :back-url="$cartPage ? route('customer.table.browse', $token) : route('customer.table.menu', $token)"
    :cart-url="route('customer.table.browse', ['token' => $token, 'step' => 'cart'])" :context-label="$table->name" :cart-page="$cartPage"/>


<main class="customer-content">

    

    <h1>{{ request()->query('step') === 'cart' ? __('Your cart') : __('Our menu') }}</h1>

    @if(request()->query('step') === 'cart')
        

        
    @endif
    

    @if($errors->any())
        <div class="errors">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @unless($cartPage)
    <nav class="customer-categories">
        @foreach($categories as $category)
            <a href="#category-{{ $category->id }}">
                {{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}
            </a>
        @endforeach
    </nav>
    <input id="menu-search" placeholder="{{ __('Search menu') }}" type="search">
    @endunless

    

    <form id="customer-order"
          data-persist-cart="true"
          data-cart-step="{{ request()->query('step') === 'cart' ? 'cart' : 'menu' }}"
          data-cart-url="{{ route('customer.table.browse', ['token' => $token, 'step' => 'cart']) }}"
          data-currency="{{ $restaurant->currency }}"
          action="{{ route('customer.order.store', $token) }}"
          method="POST">

        @csrf
        <input type="hidden" name="reference" value="{{ $reference }}">

        @foreach($categories as $category)
            <section id="category-{{ $category->id }}" @if($cartPage) hidden @endif>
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
        @if($cartPage)
            <a class="button secondary dq-app-bill-link" href="{{ route('customer.table.bill', $token) }}"><x-dineqr.icon name="receipt"/> {{ __('Bill & Pay') }}</a>
        @endif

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
                <span id="cart-count" class="muted">{{ __('Items') }}: 0</span>
                <strong id="cart-total">0.00</strong>
            </div>

            <button type="submit" id="place-order" disabled>
                {{ request()->query('step') === 'cart'
                    ? __('Send order')
                    : __('View cart') }}
            </button>
        </div>
    </form>
</main>

<script src="{{ asset('js/dineqr/customer-ordering.js').'?v=8-foundation' }}" defer></script>

</body>
</html>
