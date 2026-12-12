<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DineQR')</title>
    <link rel="stylesheet" href="{{ asset('css/dineqr/auth.css') }}">
</head>
<body>
    <header class="topbar">
        <a href="{{ route('restaurants.index') }}" class="brand">
            <span class="brand-icon">
    <svg viewBox="0 0 32 32" width="26" height="26"
         fill="none" stroke="currentColor"
         stroke-width="2.5" aria-hidden="true">
        <rect x="3" y="3" width="9" height="9" rx="2"/>
        <rect x="20" y="3" width="9" height="9" rx="2"/>
        <rect x="3" y="20" width="9" height="9" rx="2"/>
        <path d="M20 20h9v5h-5v4h-4M16 3v9M3 16h9"/>
    </svg>
</span>
            DineQR
        </a>

        @auth
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="secondary" type="submit">{{ __('Sign out') }}</button>
            </form>
        @endauth
    </header>

    <main class="page">
        @if ($errors->any())
            <div class="errors" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    <footer> {{ __('DineQR — Restaurant Management System') }} </footer>
</body>
</html>
