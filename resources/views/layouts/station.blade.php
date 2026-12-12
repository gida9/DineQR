<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">

    <title>{{ $restaurant->name }} | {{ ucfirst($kind) }}</title>

    @foreach(['auth', 'customer-ordering', 'restaurant-brand', 'stations'] as $sheet)
        <link rel="stylesheet"
              href="{{ asset('css/dineqr/'.$sheet.'.css') }}">
    @endforeach
</head>

<body>
<header class="dq-station-header">
    <x-dineqr.restaurant-brand :restaurant="$restaurant"/>

    @isset($employee)
        {{-- Authenticated employee workspace --}}
        <div class="dq-employee-identity">
            <strong>{{ $employee->name }}</strong>
            <span class="muted">
                {{ __(ucfirst($membership?->role ?? $kind)) }}
                ·
                {{ $kind === 'kitchen' ? __('Kitchen Workspace') : __('Waiter Workspace') }}
            </span>
        </div>

        <div class="dq-employee-actions">
            <form method="POST"
                  action="{{ route('dineqr.language',
                      app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                @csrf
                <button type="submit" class="secondary">
                    {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                </button>
            </form>

            <a class="button secondary"
               href="{{ route('restaurants.index') }}">
                {{ __('My restaurants') }}
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="secondary">{{ __('Sign out') }}</button>
            </form>
        </div>
    @else
        <span class="muted">{{ $link->name }}</span>

        @if(session()->has('dqstation.'.$kind.'.'.hash('sha256', $code)))
            <form method="POST"
                  action="{{ route('stations.logout', [$kind, $code]) }}">
                @csrf
                <button class="secondary">{{ __('Sign out') }}</button>
            </form>
        @endif
    @endisset
</header>

<main class="dq-station-content">

    @if(session('success'))
        <p class="dq-station-success">{{ session('success') }}</p>
    @endif

    @foreach($errors->all() as $error)
        <p class="dq-station-error">{{ $error }}</p>
    @endforeach

    @yield('content')

</main>

@stack('scripts')
</body>
</html>
