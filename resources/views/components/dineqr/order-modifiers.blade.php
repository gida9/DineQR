@props([
    'item',
    'currency' => null,
    'showPrices' => false,
])

@php
    $snapshot = $item->modifier_snapshot ?? [];
    $arabic = app()->getLocale() === 'ar';
@endphp

@if(is_array($snapshot) && count($snapshot))

    <ul class="dq-order-modifiers">

        @foreach($snapshot as $option)

            <li class="dq-order-modifier">

                <span>
                    {{ $arabic
                        ? (($option['group_name_ar'] ?? null)
                            ?: ($option['group_name'] ?? ''))
                        : ($option['group_name'] ?? '') }}:

                    {{ $arabic
                        ? (($option['option_name_ar'] ?? null)
                            ?: ($option['option_name'] ?? ''))
                        : ($option['option_name'] ?? '') }}
                </span>

                @if($showPrices)

                    <small class="dq-order-modifier-price">
                        +{{ number_format(
                            ($option['price_cents'] ?? 0) / 100,
                            2, '.', ''
                        ) }}
                        {{ $currency }}
                    </small>

                @endif

            </li>

        @endforeach

    </ul>

    @if($showPrices && $item->modifier_total_cents > 0)

        <small class="dq-order-modifier-total">
            {{ __('Options per item') }}:

            +{{ number_format(
                $item->modifier_total_cents / 100,
                2, '.', ''
            ) }}

            {{ $currency }}
        </small>

    @endif

@endif

@if(filled($item->notes))
    <p class="muted dq-line-note">{{ __('Special instructions') }}: {{ $item->notes }}</p>
@endif
