@props(['product', 'restaurant'])

@php
    $locale = app()->getLocale();

    $productName = $locale === 'ar'
        ? ($product->name_ar ?: $product->name)
        : $product->name;

    $groups = $product->modifierGroups->map(
        fn ($group) => [
            'id' => (string) $group->id,
            'name' => $locale === 'ar'
                ? ($group->name_ar ?: $group->name)
                : $group->name,
            'min' => (int) $group->min_choices,
            'max' => (int) $group->max_choices,
            'options' => $group->options->map(
                fn ($option) => [
                    'id' => (string) $option->id,
                    'name' => $locale === 'ar'
                        ? ($option->name_ar ?: $option->name)
                        : $option->name,
                    'cents' => (int) $option->price_cents,
                ]
            )->values()->all(),
        ]
    )->values()->all();
@endphp

<div class="dq-product-config"
     data-product-name="{{ $productName }}"
     data-modifier-groups="{{ json_encode(
         $groups,
         JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
     ) }}">

    <button type="button"
            class="dq-add-dish"
            data-configure-product>
        {{ count($groups)
            ? __('Choose options')
            : __('Add to cart') }}
        <span aria-hidden="true">+</span>
    </button>

    <small class="dq-product-selected"
           data-product-selected
           hidden></small>

</div>
