@extends('layouts.dineqr')

@section('title', __('Your restaurants').' | DineQR')

@section('content')
<section class="workspace">
    <span class="eyebrow">{{ __('YOUR WORKSPACE') }}</span>
    <h1>{{ __('My restaurants') }}</h1>
    <p class="muted">{{ __('Select a restaurant to continue.') }}</p>

    @forelse ($memberships as $membership)
        <article class="restaurant-card">
            <h2>{{ $membership->restaurant->name }}</h2>
            <p class="muted">{{ __(ucfirst($membership->role)) }}</p>

            @if (\App\Enums\RestaurantRole::tryFrom($membership->role)?->allows('dashboard.view'))
                <a class="button"
                    href="{{ route('restaurants.dashboard', $membership->restaurant->slug) }}">
                    {{ __('Open dashboard') }}
                </a>
            @else
                <p class="muted">{{ __('Role workspace coming soon.') }}</p>
            @endif
        </article>
    @empty
        <p>{{ __('No active restaurant memberships.') }}</p>
    @endforelse
</section>
@endsection
