@extends('layouts.workspace')

@section('title', __('Tables & QR Codes').' | DineQR')

@section('content')
<div class="section-heading">
    <span class="eyebrow">{{ __('RESTAURANT OPERATIONS') }}</span>
    <h1>{{ __('Tables & QR Codes') }}</h1>
    <p class="muted">{{ __('Manage your restaurant tables and access tokens.') }}</p>
</div>


@php
    $activeTables = $tables->where('is_active', true);

    $occupiedTables = $activeTables->filter(
        fn ($table) => $table->sessions->isNotEmpty()
    )->count();

    $availableTables = $activeTables->count()
        - $occupiedTables;
@endphp

<div class="dq-table-kpi-v2 table-summary-grid">
    @foreach([
        ['Total tables', $tables->count(), 'chair', 'blue'],
        ['Available', $availableTables, 'check', 'green'],
        ['Occupied', $occupiedTables, 'users', 'pink'],
    ] as [$label, $value, $icon, $color])
        <article class="stat-card">
            <div class="kpi-icon pastel-{{ $color }}">
                <x-dineqr.icon :name="$icon"/>
            </div>
            <span>{{ __($label) }}</span>
            <strong>{{ $value }}</strong>
        </article>
    @endforeach
</div>

<section class="panel">
    <h2>{{ __('Add table') }}</h2>
    <form class="dq-inline-add-table" method="POST"
          action="{{ route('restaurants.tables.store', $restaurant->slug) }}">
        @csrf

        <div class="field-grid">
            <div>
                <label>{{ __('Table name') }}</label>
                <input name="name" placeholder="{{ __('Table 01') }}"  required>
            </div>
            <div>
                <label>{{ __('Table code') }}</label>
                <input name="code" placeholder="T01" required maxlength="50">
            </div>
            <div>
                <label>{{ __('Capacity') }}</label>
                <input name="capacity" type="number" min="1" max="100"
                       value="4" required>
            </div>
        </div>

        <button class="form-action">
        <x-dineqr.icon name="plus"/>
        {{ __('Add table') }}
    </button>
    </form>
</section>

<div class="product-grid dq-admin-table-grid">
    @forelse($tables as $table)
        <article class="panel dq-admin-table-card">
            
<div class="dq-qr-card-header">

    <div class="module-icon {{ !$table->is_active
        ? 'pastel-red'
        : ($table->sessions->isNotEmpty()
            ? 'pastel-pink'
            : 'pastel-green') }}">

        <x-dineqr.icon name="chair"/>

    </div>

    <div class="dq-qr-card-meta">
        <h2>{{ $table->name }}</h2>

        <p class="muted">
            {{ $table->code }}
            ·
            {{ __(':count seats', [
                'count' => $table->capacity
            ]) }}
        </p>
    </div>

    <span class="status-pill
        {{ !$table->is_active
            ? 'pastel-red'
            : ($table->sessions->isNotEmpty()
                ? 'pastel-pink'
                : 'pastel-green') }}">

        {{ __(!$table->is_active
            ? 'Disabled'
            : ($table->sessions->isNotEmpty()
                ? 'Occupied'
                : 'Available')) }}

    </span>

</div>

            @if($table->qrToken)
                @if($table->is_active && $table->qrToken->is_active &&
                    (!$table->qrToken->expires_at || $table->qrToken->expires_at->isFuture()))

                    <img class="table-qr-image"
                         src="{{ route('restaurants.tables.qr', [$restaurant->slug, $table->id]) }}"
                         alt="{{ __('Table QR') }}" >

                    <label>{{ __('Customer menu URL') }}</label>
                    <input readonly value="{{ route('customer.table.menu', $table->qrToken->token) }}">

                    <div class="action-row">
                        <a class="button secondary"
                           href="{{ route('restaurants.tables.qr', [$restaurant->slug, $table->id, 'download' => 1]) }}">
                            {{ __('Download QR') }}
                        </a>

                        @if($restaurant->menu_published)
                            <a class="button"
                               href="{{ route('customer.table.menu', $table->qrToken->token) }}"
                               target="_blank" rel="noopener">
                                {{ __('Open customer menu') }}
                            </a>
                        @else
                            <a class="button secondary dq-publish-warning"
       href="{{ route('restaurants.builder.edit', $restaurant->slug) }}">
        {{ __('Publish menu first') }}
    </a>
                        @endif
                    </div>
                @endif
            @endif

            <div class="action-row">
                <form method="POST"
                      action="{{ route('restaurants.tables.toggle', [$restaurant->slug, $table->id]) }}">
                    @csrf
                    @method('PATCH')
                    <button class="secondary">
                        {{ __($table->is_active ? 'Disable' : 'Enable') }}
                    </button>
                </form>

                <form method="POST"
                      action="{{ route('restaurants.tables.destroy', [$restaurant->slug, $table->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="secondary">{{ __('Remove') }}</button>
                </form>
            </div>
        </article>
    @empty
        <div class="panel empty-state">
        <div class="module-icon pastel-blue">
            <x-dineqr.icon name="chair"/>
        </div>
        <h3>{{ __('No tables yet') }}</h3>
        <p class="muted">
            {{ __('Add your first table to start managing orders.') }}
        </p>
    </div>
    @endforelse
</div>
@endsection
