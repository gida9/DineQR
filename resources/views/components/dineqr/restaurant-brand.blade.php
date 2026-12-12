@props(['restaurant'])

@php
    $brandLogo = $restaurant->themeSetting?->logo_path
        ?: $restaurant->logo_path;
@endphp

<div {{ $attributes->merge(['class' => 'dq-restaurant-brand']) }}>

    @if($brandLogo)
        <img class="dq-restaurant-logo"
             src="{{ asset('storage/'.$brandLogo) }}"
             alt="{{ $restaurant->name }}">
    @else
        <span class="dq-restaurant-logo dq-brand-fallback">
            <x-dineqr.icon name="menu"/>
        </span>
    @endif

    <strong>{{ app()->getLocale() === 'ar' ? ($restaurant->name_ar ?: $restaurant->name) : $restaurant->name }}</strong>
</div>
