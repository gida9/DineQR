@extends('layouts.dineqr')

@section('title', __('Sign in').' | DineQR')

@section('content')
<div class="auth-card">
    <span class="eyebrow">RESTAURANT MANAGEMENT</span>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to manage your restaurant.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">{{ __('Email address') }}</label>
        <input id="email" name="email" type="email"
            value="{{ old('email') }}" required autocomplete="email">

        <label for="password">{{ __('Password') }}</label>
        <input id="password" name="password" type="password"
            required autocomplete="current-password">

        <button type="submit">{{ __('Sign in') }}</button>
    </form>

    <p class="bottom-text">
        New to DineQR?
        <a href="{{ route('register') }}">Create an account</a>
    </p>
</div>
@endsection
