@extends('layouts.workspace')

@section('title', __('Menu Management').' | DineQR')

@section('content')

<script src="{{ asset('js/dineqr/product-image-preview.js') }}"
        defer></script>
<div class="section-heading">
    <span class="eyebrow">{{ __('MENU MANAGEMENT') }}</span>
    <h1>{{ __('Menu Management') }}</h1>
    <p class="muted">{{ __('Manage categories, dishes and availability.') }}</p>
</div>

<div class="management-grid">
    <section class="panel">
        <h2>{{ __('Add category') }}</h2>
        <form method="POST"
              action="{{ route('restaurants.menu.categories.store', $restaurant->slug) }}">
            @csrf
            <label>{{ __('English name') }}</label>
            <input name="name" required maxlength="255">

            <label>{{ __('Arabic name') }}</label>
            <input name="name_ar" dir="rtl">

            <label>{{ __('Sort order') }}</label>
            <input name="sort_order" type="number" min="0" value="0" required>

            <input type="hidden" name="is_active" value="1">

            <button class="form-action">{{ __('+ Add category') }}</button>
        </form>
    </section>

    <section class="panel">
        <h2>{{ __('Add product') }}</h2>
        @if($categories->isEmpty())
            <p class="muted">{{ __('Create a category first.') }}</p>
        @else
        <form method="POST" enctype="multipart/form-data"
              action="{{ route('restaurants.menu.products.store', $restaurant->slug) }}">
            @csrf
            @include('menu.product-fields', ['product' => null])
            <button class="form-action">{{ __('+ Add product') }}</button>
        </form>
        @endif
    </section>
</div>

@forelse($categories as $category)
    <section class="panel">
        <div class="section-heading">
            <h2>{{ $category->name }}</h2>
            <span class="status-pill pastel-pink">
                {{ __(':count products', ['count' => $category->products->count()]) }}
            </span>
        </div>

        <details>
            <summary>{{ __('Edit category') }}</summary>
            <form method="POST"
                  action="{{ route('restaurants.menu.categories.update', [$restaurant->slug, $category->id]) }}">
                @csrf
                @method('PUT')

                <label>{{ __('Name') }}</label>
                <input name="name" value="{{ $category->name }}" required>

                <label>{{ __('Arabic name') }}</label>
                <input name="name_ar" value="{{ $category->name_ar }}">

                <label>{{ __('Sort order') }}</label>
                <input name="sort_order" type="number" min="0"
                       value="{{ $category->sort_order }}" required>

                <label>{{ __('Availability') }}</label>
                <select name="is_active">
                    <option value="1" @selected($category->is_active)>{{ __('Active') }}</option>
                    <option value="0" @selected(!$category->is_active)>{{ __('Inactive') }}</option>
                </select>

                <button class="form-action">{{ __('Save category') }}</button>
            </form>

            <form method="POST" class="form-action"
                  action="{{ route('restaurants.menu.categories.destroy', [$restaurant->slug, $category->id]) }}">
                @csrf
                @method('DELETE')
                <button class="secondary">{{ __('Delete empty category') }}</button>
            </form>
        </details>

        <div class="product-grid dq-admin-product-grid">
            @foreach($category->products as $product)
                <article class="product-card dq-admin-product-card">
                    @if($product->image_path)
                        <img class="product-image"
                             src="{{ asset('storage/'.$product->image_path) }}"
                             alt="{{ $product->name }}">
                    @else
                        <div class="product-image pastel-pink">{{ __('Menu item') }}</div>
                    @endif

                    <h3>{{ $product->name }}</h3>
                    <p class="muted">{{ $product->name_ar }}</p>

                    <strong>{{ $restaurant->currency }} {{ $product->price }}</strong>

                    <span class="status-pill {{ $product->is_active ? 'pastel-green' : 'pastel-red' }}">
                        {{ __($product->is_active ? 'Available' : 'Unavailable') }}
                    </span>

                    <p>{{ $product->description }}</p>

                    <form method="POST"
                          action="{{ route('restaurants.menu.products.toggle', [$restaurant->slug, $product->id]) }}">
                        @csrf
                        @method('PATCH')
                        <button class="secondary">{{ __('Toggle availability') }}</button>
                    </form>

                    <a class="button secondary dq-product-options-link"
                       href="{{ route(
                           'restaurants.modifiers.index',
                           [$restaurant->slug, $product->id]
                       ) }}">
                        <x-dineqr.icon name="menu"/>
                        {{ __('Product options') }}
                    </a>

                    <details>
                        <summary>{{ __('Edit product') }}</summary>

                        <form method="POST" enctype="multipart/form-data"
                              action="{{ route('restaurants.menu.products.update', [$restaurant->slug, $product->id]) }}">
                            @csrf
                            @method('PUT')

                            @include('menu.product-fields', ['product' => $product])

                            <label>
                                <input class="checkbox" type="checkbox" name="remove_image" value="1">
                                {{ __('Remove image') }}
                            </label>

                            <button class="form-action">{{ __('Save product') }}</button>
                        </form>

                        <form method="POST" class="form-action"
                              action="{{ route('restaurants.menu.products.destroy', [$restaurant->slug, $product->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="secondary">{{ __('Remove product') }}</button>
                        </form>
                    </details>
                </article>
            @endforeach
        </div>
    </section>
@empty
    <div class="panel muted">{{ __('No menu categories yet.') }}</div>
@endforelse
@endsection
