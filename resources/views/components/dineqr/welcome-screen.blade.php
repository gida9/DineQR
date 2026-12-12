@props(['restaurant', 'tableName', 'menuUrl', 'paymentUrl', 'preview' => false])
    <header class="dq-landing-header dq-welcome-header">

        <x-dineqr.restaurant-brand
            :restaurant="$restaurant"
            class="dq-brand-centered"/>

        

        <span class="status-pill pastel-blue">
            <x-dineqr.icon name="chair"/>
            {{ $tableName }}
        </span>

    </header>

    <div class="dq-welcome-copy"><h1>{{ __('Welcome!') }}</h1><p class="muted">{{ __('Enjoy your dining experience') }}</p></div>
    @if($preview)<template id="dq-default-menu-icon"><x-dineqr.icon name="menu"/></template>@endif
    <div class="dq-landing-actions">

        <a class="dq-landing-action"
           href="{{ $menuUrl }}" @if($preview) data-preview-target="menu" @endif>

            <span class="dq-action-icon pastel-pink" data-dq-menu-icon>
                @if($restaurant->themeSetting?->menu_icon_path)
                    <img class="dq-custom-menu-icon" src="{{ asset('storage/'.$restaurant->themeSetting->menu_icon_path) }}" alt="">
                @else
                    <x-dineqr.icon name="menu"/>
                @endif
            </span>

            <span class="dq-action-content">
                <strong>{{ __('Menu') }}</strong>
                
            </span>

            <x-dineqr.icon name="arrow-right"/>

        </a>

        <a class="dq-landing-action"
           href="{{ $paymentUrl }}" @if($preview) data-preview-target="payment" @endif>

            <span class="dq-action-icon pastel-green">
                <x-dineqr.icon name="wallet"/>
            </span>

            <span class="dq-action-content">
                <strong>{{ __('Payment') }}</strong>
                
            </span>

            <x-dineqr.icon name="arrow-right"/>

        </a>

    </div>

