<div class="dq-modifier-fields">

    <label>
        {{ __('English name') }}
        <input name="name"
               maxlength="120"
               value="{{ $option?->name }}"
               required>
    </label>

    <label>
        {{ __('Arabic name') }}
        <input name="name_ar"
               maxlength="120"
               dir="rtl"
               value="{{ $option?->name_ar }}">
    </label>

    <label>
        {{ __('Additional price') }}
        ({{ $restaurant->currency }})

        <input name="price"
               type="number"
               min="0"
               max="999999.99"
               step="0.01"
               value="{{ number_format(
                    ($option?->price_cents ?? 0) / 100,
                    2, '.', ''
               ) }}"
               required>
    </label>

    <label>
        {{ __('Sort order') }}
        <input name="sort_order"
               type="number"
               min="0" max="100000"
               value="{{ $option?->sort_order ?? 0 }}"
               required>
    </label>

    <label>
        {{ __('Status') }}
        <select name="is_active" required>
            <option value="1"
                @selected($option?->is_active ?? true)>
                {{ __('Active') }}
            </option>

            <option value="0"
                @selected($option && !$option->is_active)>
                {{ __('Inactive') }}
            </option>
        </select>
    </label>

</div>
