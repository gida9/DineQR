@extends('layouts.station')

@section('content')

<div class="dq-kitchen-toolbar">
    <h1>{{ __('Kitchen Display') }}</h1>

    <button type="button"
            id="dq-sound-toggle"
            class="secondary"
            aria-pressed="false">
        {{ __('Enable order sound') }}
    </button>
</div>
<p id="station-connection" class="muted">{{ __('Connecting...') }}</p>

<div id="station-feed"
     data-url="{{ $feedUrl ?? route('stations.feed', $code) }}">
    Loading orders...
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/dineqr/station-feed.js') }}" defer></script>
@endpush
