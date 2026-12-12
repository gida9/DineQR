@extends('layouts.workspace')

@section('title', __('Dashboard').' | DineQR')

@section('content')
<section class="workspace">
    <span class="eyebrow">{{ __('RESTAURANT OVERVIEW') }}</span>
    <h1>{{ $restaurant->name }}</h1>
    <p class="muted">{{ __('Welcome to your restaurant workspace.') }}</p>

    <div class="stats-grid dq-compact-kpis">
        @foreach ($stats as $label => $value)
            <article class="stat-card">

                @php
                    [$statIcon, $statColor] = match($label) {
                        'Menu Categories' => ['layers', 'pink'],
                        'Menu Products' => ['menu', 'purple'],
                        'Tables' => ['chair', 'blue'],
                        'Orders' => ['orders', 'orange'],
                        default => ['dashboard', 'indigo'],
                    };
                @endphp

                <div class="kpi-icon pastel-{{ $statColor }}">
                    <x-dineqr.icon :name="$statIcon"/>
                </div>
                <span>{{ __($label) }}</span>
                <strong>{{ $value }}</strong>
            </article>
        @endforeach
    </div>

    <article class="restaurant-card">
        <h2>{{ __('Restaurant workspace') }}</h2>
        <p class="muted">
            {{ __('Menu, table management and ordering modules are being connected.') }}
        </p>
        <a href="{{ route('restaurants.index') }}">{{ __('My restaurants') }}</a>
    </article>
</section>
@endsection
