@props(['product', 'restaurant', 'mode' => 'order'])
@php
    $name = app()->getLocale() === 'ar' ? ($product->name_ar ?: $product->name) : $product->name;
    $description = app()->getLocale() === 'ar' ? ($product->description_ar ?: $product->description) : $product->description;
@endphp
<article class="customer-product" @if($mode === 'order') data-product="{{ $product->id }}" data-price="{{ $product->price }}" @elseif($mode === 'preview') data-preview-product-category="{{ $product->qr_menu_category_id }}" @endif>
    <div class="dq-dish-media">
        @if($product->image_path)
            <img class="dish-image" src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $name }}" loading="lazy">
        @else
            <div class="dish-image"><x-dineqr.icon name="menu"/></div>
        @endif
    </div>
    <div class="dish-body">
        <h3>{{ $name }}</h3>
        <p class="muted">{{ $description }}</p>
        <strong class="dq-dish-price">{{ $product->price }} {{ $restaurant->currency }}</strong>
        @if($mode === 'order')
            <x-dineqr.product-options :product="$product" :restaurant="$restaurant"/>
        @elseif($mode === 'preview')
            <button type="button" class="dq-add-dish" data-preview-target="cart">{{ __('Add to cart') }} <span aria-hidden="true">+</span></button>
        @endif
    </div>
</article>
