@extends('layouts.dineqr')

@section('title', __('Create account').' | DineQR')

@section('content')
<div class="auth-card">
    <span class="eyebrow">GET STARTED</span>
    <h1>Create your restaurant</h1>
    <p class="muted">Set up your DineQR workspace.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label for="name">{{ __('Full name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}"
            required autocomplete="name">

        <label for="restaurant_name">{{ __('Restaurant name') }}</label>
        <input id="restaurant_name" name="restaurant_name"
            value="{{ old('restaurant_name') }}" required>

        <label for="email">{{ __('Email address') }}</label>
        <input id="email" name="email" type="email"
            value="{{ old('email') }}" required autocomplete="email">

        <label for="password">{{ __('Password') }}</label>
        <input id="password" name="password" type="password"
            minlength="10" required autocomplete="new-password">

        <label for="password_confirmation">{{ __('Confirm password') }}</label>
        <input id="password_confirmation" name="password_confirmation"
            type="password" required autocomplete="new-password">

        <button type="submit">{{ __('Create restaurant') }}</button>
    </form>

    <p class="bottom-text">
        Already registered?
        <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
    </p>
</div>
@endsection
