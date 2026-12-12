<label>{{ __('Category') }}</label>
<select name="qr_menu_category_id" required>
    @foreach($categories as $item)
        <option value="{{ $item->id }}"
            @selected($product?->qr_menu_category_id === $item->id)>
            {{ $item->name }}
        </option>
    @endforeach
</select>

<label>{{ __('Product name') }}</label>
<input name="name" value="{{ $product?->name }}" required maxlength="255">

<label>{{ __('Arabic name') }}</label>
<input name="name_ar" value="{{ $product?->name_ar }}" dir="rtl">

<label>{{ __('Description') }}</label>
<textarea name="description">{{ $product?->description }}</textarea>

<label>{{ __('Arabic description') }}</label>
<textarea name="description_ar" dir="rtl">{{ $product?->description_ar }}</textarea>

<div class="field-grid">
    <div>
        <label>{{ __('Price (:currency)', ['currency' => $restaurant->currency]) }}</label>
        <input name="price" type="number" step="0.01" min="0"
               max="999999.99" value="{{ $product?->price ?? '0.00' }}" required>
    </div>
    <div>
        <label>{{ __('Sort order') }}</label>
        <input name="sort_order" type="number" min="0"
               value="{{ $product?->sort_order ?? 0 }}" required>
    </div>
</div>

<label>{{ __('Product image') }}</label>
<div class="dq-image-upload">
    <div class="dq-image-preview">
        <x-dineqr.icon name="menu"/>
        <img alt="{{ __('Product image preview') }}"
             @if($product?->image_path)
                 src="{{ asset('storage/'.$product->image_path) }}"
             @else
                 hidden
             @endif>
    </div>
    <div class="dq-image-upload-control">
        <strong>{{ __('Product image') }}</strong>
        <small class="muted">{{ __('JPG, PNG, WEBP · Up to 2 MB') }}</small>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <small class="dq-image-message" role="status"></small>
    </div>
</div>
