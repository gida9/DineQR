@php
    $member = request()->attributes->get('restaurant_membership');
    $role = \App\Enums\RestaurantRole::tryFrom($member?->role ?? '');

    $links = [
        ['Overview', 'dashboard.view', 'restaurants.dashboard', 'indigo', 'dashboard'],
        ['Menu Management', 'menu.manage', 'restaurants.menu.index', 'pink', 'menu'],
        ['Menu Builder & Publish', 'theme.manage', 'restaurants.builder.edit', 'purple', 'palette'],
        ['Drive-Thru', 'orders.manage', 'restaurants.drive-thru.index', 'blue', 'car'],
        ['Live Orders', 'orders.view', 'restaurants.orders.index', 'blue', 'orders'],
        ['Kitchen Workspace', 'kitchen.manage', 'restaurants.work.kitchen', 'teal', 'kitchen'],
        ['Waiter Workspace', 'orders.create', 'restaurants.work.waiter', 'teal', 'waiter'],
        ['Vehicle Bills', 'payments.manage', 'restaurants.vehicle-bills.index', 'blue', 'car'],
        ['Payment History', 'payments.manage', 'restaurants.payments.history', 'green', 'receipt'],
        ['Cashier & Bills', 'payments.manage', 'restaurants.billing.index', 'green', 'wallet'],
        ['Reports', 'reports.view', 'restaurants.reports.index', 'purple', 'chart'],
        ['Customer Ratings', 'reports.view', 'restaurants.ratings.index', 'yellow', 'chart'],
        ['Staff & Permissions', 'staff.manage', 'restaurants.staff.index', 'purple', 'users'],
        ['Restaurant Settings', 'restaurant.manage', 'restaurants.settings.index', 'indigo', 'settings'],
        ['Access Links', 'staff.manage', 'restaurants.stations.index', 'teal', 'link'],
        ['Reservations', 'tables.manage', 'restaurants.reservations.index', 'yellow', 'chair'],
        ['Tables & QR Codes', 'tables.manage', 'restaurants.tables.index', 'blue', 'qr'],
    ];
@endphp

<aside class="workspace-sidebar">
    <a class="brand" href="{{ route('restaurants.index') }}">
        <span class="brand-icon">
            <svg viewBox="0 0 32 32" width="25" height="25"
                 fill="none" stroke="currentColor" stroke-width="2.5">
                <rect x="3" y="3" width="9" height="9" rx="2"/>
                <rect x="20" y="3" width="9" height="9" rx="2"/>
                <rect x="3" y="20" width="9" height="9" rx="2"/>
                <path d="M20 20h9v5h-5v4h-4M16 3v9M3 16h9"/>
            </svg>
        </span>
        dineQR
    </a>

    <div class="workspace-restaurant">
        <span class="muted">{{ __('RESTAURANT') }}</span>
        <strong>{{ app()->getLocale() === 'ar'
        ? ($restaurant->name_ar ?: $restaurant->name)
        : $restaurant->name }}</strong>
    </div>

    <nav class="workspace-nav">
        <small>{{ __('MANAGEMENT') }}</small>

        @foreach($links as [$label, $permission, $route, $color, $number])
            @if($role?->allows($permission))
                <a href="{{ route($route, $restaurant->slug) }}"
                   class="nav-item {{ request()->route()?->getName() === $route ? 'nav-active' : '' }}">
                    <span class="nav-icon">
                        <x-dineqr.icon :name="$number"/>
                    </span>
                    {{ __($label) }}
                </a>
            @endif
        @endforeach
    </nav>

    <div class="sidebar-bottom">
        <a href="{{ route('restaurants.index') }}">{{ __('Switch restaurant') }}</a>
        <span class="muted">{{ __('DineQR Workspace') }}</span>
    </div>
</aside>
