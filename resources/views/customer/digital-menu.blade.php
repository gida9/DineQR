<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $restaurant->name }} | {{ __('Digital Menu') }}</title>
    @foreach(['auth','customer-ordering','restaurant-brand'] as $sheet)
        <link rel="stylesheet" href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
    @endforeach
    <x-dineqr.customer-theme :restaurant="$restaurant" :preview="$preview"/>
</head>
<body class="dq-menu-page dq-app-ordering" data-customer-layout="{{ $theme?->customer_layout ?? 'clean' }}">
<header class="customer-top dq-app-header"><div class="customer-brand dq-app-header-row">
    <div class="dq-app-identity"><x-dineqr.restaurant-brand :restaurant="$restaurant"/></div>
    <x-dineqr.customer-language/>
</div></header>
<main class="customer-content">
    @if($preview)<p class="muted">{{ __('Private preview') }}</p>@endif
    <h1>{{ __('Our menu') }}</h1>
    @if($restaurant->description)<p class="muted">{{ $restaurant->description }}</p>@endif
    <nav class="customer-categories" aria-label="{{ __('Categories') }}">
        @foreach($categories as $category)
            @if($category->products->isNotEmpty())<a href="#category-{{ $category->id }}">{{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}</a>@endif
        @endforeach
    </nav>
    @forelse($categories as $category)
        @if($category->products->isNotEmpty())
            <section id="category-{{ $category->id }}"><h2>{{ app()->getLocale() === 'ar' ? ($category->name_ar ?: $category->name) : $category->name }}</h2>
                <div class="customer-products">@foreach($category->products as $product)<x-dineqr.menu-dish :product="$product" :restaurant="$restaurant" mode="browse"/>@endforeach</div>
            </section>
        @endif
    @empty <p>{{ __('No available menu items yet.') }}</p> @endforelse
</main>
</body></html>
