@props(['restaurant','backUrl','cartUrl','contextLabel','cartPage'=>false])
<header class="customer-top dq-app-header">
    <div class="customer-brand dq-app-header-row">
        <a class="dq-app-icon-button dq-app-back" href="{{ $backUrl }}" aria-label="{{ __('Back') }}"><x-dineqr.icon name="customer-back"/></a>
        <div class="dq-app-identity">
            <x-dineqr.restaurant-brand :restaurant="$restaurant"/>
            <small>{{ is_numeric($contextLabel) ? __('Table :name', ['name' => $contextLabel]) : $contextLabel }}</small>
        </div>
        <x-dineqr.customer-language/>
        @unless($cartPage)
            <a class="dq-app-icon-button dq-app-cart" href="{{ $cartUrl }}" aria-label="{{ __('View cart') }}">
                <x-dineqr.icon name="customer-cart"/>
                <span id="dq-header-cart-count" class="dq-app-cart-count" hidden>0</span>
            </a>
        @endunless
    </div>
</header>
