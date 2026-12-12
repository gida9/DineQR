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

    <span class="muted">{{ $link->name }}</span>

    @if(session()->has('dqstation.'.$kind.'.'.hash('sha256', $code)))
        <form method="POST"
              action="{{ route('stations.logout', [$kind, $code]) }}">
            @csrf
            <button class="secondary">{{ __('Sign out') }}</button>
        </form>
    @endif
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
