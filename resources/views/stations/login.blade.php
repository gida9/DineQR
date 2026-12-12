@extends('layouts.station')

@section('content')

<div class="dq-station-login">
    <img class="dq-station-illustration"
         src="{{ asset('images/dineqr/'.(
             $kind === 'kitchen' ? 'chef.svg' : 'waiter.svg'
         )) }}"
         alt="">
    <h1>{{ ucfirst($kind) }} access</h1>
    <p class="muted">Enter your station password.</p>

    <form method="POST"
          action="{{ route('stations.login', [$kind, $code]) }}">
        @csrf

        <label>{{ __('Password') }}
            <input type="password" name="password"
                   required autocomplete="current-password">
        </label>

        <button>Unlock station</button>
    </form>
</div>

@endsection
