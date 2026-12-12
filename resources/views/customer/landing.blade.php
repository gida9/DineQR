<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $restaurant->name }} | Welcome</title>

    <link rel="stylesheet" href="{{ asset('css/dineqr/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/customer-ordering.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/restaurant-brand.css') }}">

<x-dineqr.customer-theme :restaurant="$restaurant ?? $order->restaurant"/>
</head>

<body class="dq-customer-page dq-welcome-page" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">

<main class="dq-landing">
<x-dineqr.customer-language/>

    <x-dineqr.welcome-screen :restaurant="$restaurant" :table-name="$table->name" :menu-url="route('customer.table.browse', $token)" :payment-url="route('customer.table.bill', $token)"/>


    @if(session('dineqr.orders'))
        <x-dineqr.customer-services :token="$token"/>
    @endif

    <footer class="dq-powered">
        {{ __('Powered by') }} <strong>DineQR.</strong>
    </footer>

</main>

</body>
</html>
