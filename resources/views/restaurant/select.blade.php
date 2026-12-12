@extends('layouts.dineqr')

@section('title', __('Your restaurants').' | DineQR')

@section('content')
<section class="workspace">
    <span class="eyebrow">{{ __('YOUR WORKSPACE') }}</span>
    <h1>{{ __('My restaurants') }}</h1>
    <p class="muted">{{ __('Select a restaurant to continue.') }}</p>

    @forelse ($memberships as $membership)
        @php
            $role = \App\Enums\RestaurantRole::from($membership->role);
        @endphp

        <article class="restaurant-card"
                 data-role="{{ $role->value }}">
            <h2>{{ app()->getLocale() === 'ar'
                ? ($membership->restaurant->name_ar ?: $membership->restaurant->name)
                : $membership->restaurant->name }}</h2>
            <p class="muted">{{ __(ucfirst($role->value)) }}</p>

            <a class="button"
               href="{{ route($role->workspaceRoute(), $membership->restaurant->slug) }}">
                {{ __($role->workspaceLabel()) }}
            </a>
        </article>
    @empty
        <p>{{ __('No active restaurant memberships.') }}</p>
    @endforelse
</section>
@endsection
