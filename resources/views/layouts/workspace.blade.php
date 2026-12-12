<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DineQR')</title>
    <link rel="stylesheet" href="{{ asset('css/dineqr/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dineqr/workspace.css') }}">
    <link rel="stylesheet"
          href="{{ asset('css/dineqr/localization.css') }}">
</head>
<body>
<div class="workspace-shell">
    @include('restaurant.partials.sidebar')

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <span class="muted">{{ __('Workspace') }} / {{ app()->getLocale() === 'ar'
        ? ($restaurant->name_ar ?: $restaurant->name)
        : $restaurant->name }}</span>
            </div>
            <div class="dq-topbar-actions">

                <form method="POST"
                      class="dq-language-switch"
                      action="{{ route('dineqr.language',
                          app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                    @csrf
                    
<button type="submit"
        class="secondary dq-topbar-icon"
        title="{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}"
        aria-label="{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}">

<svg xmlns="http://www.w3.org/2000/svg"
     width="20" height="20" viewBox="0 0 24 24"
     fill="none" stroke="currentColor"
     stroke-width="1.7" stroke-linecap="round"
     stroke-linejoin="round" aria-hidden="true">
    <circle cx="12" cy="12" r="10"/>
    <path d="M2 12h20"/>
    <path d="M12 2a15 15 0 0 1 0 20"/>
    <path d="M12 2a15 15 0 0 0 0 20"/>
</svg>
</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                @csrf
                
<button type="submit"
        class="secondary dq-topbar-icon dq-logout-icon"
        title="{{ __('Sign out') }}"
        aria-label="{{ __('Sign out') }}">

<svg xmlns="http://www.w3.org/2000/svg"
     width="20" height="20" viewBox="0 0 24 24"
     fill="none" stroke="currentColor"
     stroke-width="1.7" stroke-linecap="round"
     stroke-linejoin="round" aria-hidden="true">
    <path d="M10 17l5-5-5-5"/>
    <path d="M15 12H3"/>
    <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
</svg>
</button>
            </form>
            </div>
        </header>

        <section class="workspace-content">
            @if(session('success'))
                <div class="notice pastel-green" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="notice pastel-red" role="alert">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </section>
    </main>
</div>
</body>
</html>
