@extends('layouts.workspace')

@section('title', __('Table Reservations').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/stations.css') }}">

<h1>{{ __('Table Reservations') }}</h1>
<p class="muted">{{ __('Manage table availability and reservations.') }}</p>

<div class="dq-table-legend">
    <span class="dq-legend-available">{{ __('Available') }}</span>
    <span class="dq-legend-occupied">{{ __('Occupied') }}</span>
    <span class="dq-legend-reserved">{{ __('Reserved') }}</span>
</div>

<div class="dq-reservation-grid">

@foreach($tables as $table)

    @php
        $reserved = $table->reserved_until &&
            \Illuminate\Support\Carbon::parse(
                $table->reserved_until
            )->isFuture();

        $state = !$table->is_active
            ? 'disabled'
            : ($table->sessions->isNotEmpty()
                ? 'occupied'
                : ($reserved ? 'reserved' : 'available'));
    @endphp

    <article class="dq-reservation-card">

        <div class="dq-table-choice dq-table-{{ $state }}">

            <x-dineqr.table-illustration/>

            <strong>{{ $table->name }}</strong>

            <small>{{ __(':count seats', ['count' => $table->capacity]) }}</small>

            <strong>{{ __(ucfirst($state)) }}</strong>

        </div>

        @if($state === 'available')

            <form method="POST"
                  action="{{ route('restaurants.reservations.reserve', [
                      $restaurant->slug, $table->id
                  ]) }}">
                @csrf

                <label>{{ __('Reservation name') }}
                    <input name="name" maxlength="120">
                </label>

                <label>{{ __('Duration') }}
                    <select name="minutes">
                        <option value="30">{{ __('30 minutes') }}</option>
                        <option value="60">{{ __('1 hour') }}</option>
                        <option value="120">{{ __('2 hours') }}</option>
                        <option value="180">{{ __('3 hours') }}</option>
                    </select>
                </label>

                <button>{{ __('Reserve table') }}</button>

            </form>

        @elseif($state === 'reserved')

            <p>{{ $table->reservation_name }}</p>

            <p class="muted">
                {{ __('Reserved until:') }}
                {{ \Illuminate\Support\Carbon::parse(
                    $table->reserved_until
                )->timezone($restaurant->timezone)->format('h:i A') }}
            </p>

            <form method="POST"
                  action="{{ route('restaurants.reservations.release', [
                      $restaurant->slug, $table->id
                  ]) }}">
                @csrf
                @method('DELETE')

                <button>{{ __('Release reservation') }}</button>

            </form>

        @endif

    </article>

@endforeach

</div>

@endsection
