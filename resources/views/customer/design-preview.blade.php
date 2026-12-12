
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>{{ __('Design preview') }}</title>

    <link rel="stylesheet"
          href="{{ asset('css/dineqr/auth.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/dineqr/customer-ordering.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/dineqr/restaurant-brand.css') }}">

    <x-dineqr.customer-theme
        :restaurant="$restaurant"
        :preview="true"/>
</head>

<body class="dq-phone-preview" data-customer-layout="{{ $restaurant->themeSetting?->customer_layout ?? 'clean' }}">

<main class="dq-preview-shell dq-landing">

    <section class="dq-preview-stage">
        <div data-preview-page="landing">
            <x-dineqr.welcome-screen :restaurant="$restaurant" :table-name="__('Sample table')" menu-url="#menu" payment-url="#payment" :preview="true"/>
        </div>

        @php
            $previewCategories = $restaurant->categories()->where('is_active',true)
                ->with(['products' => fn($q) => $q->where('is_active',true)->orderBy('sort_order')])
                ->orderBy('sort_order')->get();
            $previewProducts = $previewCategories->flatMap(fn($c) => $c->products)->take(24);
            $previewCart = $previewProducts->take(2);
        @endphp
        <div data-preview-page="menu" hidden>
            <header class="customer-top dq-preview-menu-header dq-app-header-row">
                <button type="button" class="dq-app-icon-button dq-app-back secondary" data-preview-target="landing" aria-label="{{ __('Back') }}"><x-dineqr.icon name="customer-back"/></button>
                <div class="dq-app-identity"><x-dineqr.restaurant-brand :restaurant="$restaurant"/><small>{{ __('Sample table') }}</small></div>
                <button type="button" class="dq-app-icon-button dq-app-cart secondary" data-preview-target="cart" aria-label="{{ __('View cart') }}"><x-dineqr.icon name="customer-cart"/></button>
            </header>
            <nav class="customer-categories" aria-label="{{ __('Categories') }}">
                <button type="button" class="secondary" data-preview-category="all">{{ __('All') }}</button>
                @foreach($previewCategories as $category)
                    <button type="button" class="secondary" data-preview-category="{{ $category->id }}">{{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}</button>
                @endforeach
            </nav>
            <h1>{{ __('Our menu') }}</h1>
            <input type="search" aria-label="{{ __('Search menu') }}" placeholder="{{ __('Search menu') }}" data-preview-search>
            <div class="customer-products">
                @forelse($previewProducts as $product)
                    <x-dineqr.menu-dish :product="$product" :restaurant="$restaurant" mode="preview"/>
                @empty
                    <p class="dq-preview-empty">{{ __('Add active dishes with photos in Menu Management to preview your real menu.') }}</p>
                @endforelse
            </div>
            
        </div>

        <div data-preview-page="cart" hidden>
            <x-dineqr.restaurant-brand :restaurant="$restaurant" class="dq-brand-centered"/>
            <h1>{{ __('Your cart') }}</h1>
            <section class="dq-preview-cart-panel">
                @forelse($previewCart as $product)
                    <div class="dq-preview-item dq-preview-cart-item">
                        <x-dineqr.product-image :path="$product->image_path" :name="$product->name"/>
                        <div><strong>{{ $product->name }}</strong><p class="muted">{{ __('Qty: 1') }}</p></div>
                        <strong class="dq-preview-price">{{ $product->price }}</strong>
                    </div>
                @empty
                    <p class="muted">{{ __('Your cart is empty. Add dishes to preview product images.') }}</p>
                @endforelse
                <div class="dq-review-total"><span>{{ __('Total') }}</span><strong class="dq-preview-price">{{ number_format($previewCart->sum('price'),2) }} {{ $restaurant->currency }}</strong></div>
                <button type="button" class="dq-preview-wide" data-preview-target="tracking" @disabled($previewCart->isEmpty())>{{ __('Confirm order') }}</button>
                <button type="button" class="secondary dq-preview-wide" data-preview-target="menu">{{ __('Back to menu') }}</button>
            </section>
            <small class="muted">{{ __('Example basket — no real order is created.') }}</small>
        </div>

        <div data-preview-page="tracking" hidden>
            <x-dineqr.restaurant-brand :restaurant="$restaurant" class="dq-brand-centered"/>

            <h1>{{ __('Track your order') }}</h1>

            <p>{{ __('Order received') }}</p>
            <p>{{ __('Preparing your food') }}</p>
            <p>{{ __('Ready for collection') }}</p>

            <button type="button" data-preview-target="payment">
                {{ __('View bill') }}
            </button>

        </div>

        <div data-preview-page="payment" hidden>
            <x-dineqr.restaurant-brand :restaurant="$restaurant" class="dq-brand-centered"/>

            <h1>{{ __('Your bill') }}</h1>

            <p>{{ __('Total amount') }}</p>

            <h2 class="dq-preview-price">
                {{ number_format($previewCart->sum('price'), 2) }} {{ $restaurant->currency }}
            </h2>

            <button type="button">{{ __('Pay full bill') }}</button>
            <button type="button" class="secondary">{{ __('Split bill') }}</button>

            <p>{{ __('Preview only — no payment will be processed.') }}</p>

        </div>

    </section>

    <footer class="dq-powered">{{ __('Powered by') }} <strong>DineQR.</strong></footer>

</main>

<script defer
        src="{{ asset('js/dineqr/design-preview.js') }}"></script>

</body>
</html>
