@props(['name' => 'dashboard'])

<svg xmlns="http://www.w3.org/2000/svg"
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="1.6"
     stroke-linecap="round"
     stroke-linejoin="round"
     aria-hidden="true"
     {{ $attributes->merge(['class' => 'dq-icon']) }}>

    @switch($name)
@case('customer-cart')
        <path d="M3 4h2l2.2 10.5a2 2 0 0 0 2 1.5h8.6a2 2 0 0 0 2-1.5L21 7H6"/>
        <circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>
@break
@case('customer-back')
        <path d="m15 18-6-6 6-6"/>
@break

@case('dashboard')

        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
    
@break

@case('menu')

        <path d="M3 3v5a4 4 0 0 0 8 0V3"/>
        <path d="M7 3v18M20 3v18"/>
        <path d="M20 3c-4 2-5 5-5 9h5"/>
    
@break

@case('palette')

        <path d="M12 3a9 9 0 1 0 0 18h2a2 2 0 0 0 1.5-3.3 2 2 0 0 1 1.5-3.3H19a2 2 0 0 0 2-2C21 7 17 3 12 3Z"/>
        <circle cx="7.5" cy="10" r=".8"/>
        <circle cx="11" cy="6.5" r=".8"/>
        <circle cx="16" cy="8" r=".8"/>
        <circle cx="7.5" cy="15" r=".8"/>
    
@break

@case('qr')

        <rect x="3" y="3" width="6" height="6" rx="1"/>
        <rect x="15" y="3" width="6" height="6" rx="1"/>
        <rect x="3" y="15" width="6" height="6" rx="1"/>
        <path d="M15 15h3v3h3v3h-6z"/>
        <path d="M12 3v6M3 12h6M12 12h3M21 12v3"/>
    
@break

@case('layers')

        <path d="m12 3 9 5-9 5-9-5Z"/>
        <path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>
    
@break

@case('table')

        <rect x="3" y="5" width="18" height="9" rx="2"/>
        <path d="M6 14v7M18 14v7M3 10h18"/>
    
@break

@case('orders')

        <rect x="5" y="4" width="14" height="17" rx="2"/>
        <rect x="9" y="2" width="6" height="4" rx="1"/>
        <path d="M9 11h6M9 15h6M9 18h4"/>
    
@break

@case('kitchen')

        <path d="M6 14a5 5 0 0 1-1-9 5 5 0 0 1 7-2 5 5 0 0 1 7 2 5 5 0 0 1-1 9v6H6Z"/>
        <path d="M6 16h12"/>
    
@break

@case('waiter')

        <path d="M3 16h18M2 20h20"/>
        <path d="M5 16a7 7 0 0 1 14 0M12 6v3"/>
        <circle cx="12" cy="4" r="1"/>
    
@break

@case('wallet')

        <rect x="3" y="5" width="18" height="15" rx="3"/>
        <path d="M21 10h-5a3 3 0 0 0 0 6h5"/>
        <path d="M16 13h.01"/>
    
@break

@case('chart')

        <path d="M3 3v18h18M7 16v-5M12 16V7M17 16V4"/>
    
@break

@case('users')

        <circle cx="9" cy="7" r="3"/>
        <path d="M3 21v-3a6 6 0 0 1 12 0v3"/>
        <path d="M16 4a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5v2"/>
    
@break

@case('receipt')

        <path d="M5 3l3 2 4-2 4 2 3-2v18l-3-2-4 2-4-2-3 2Z"/>
        <path d="M9 9h6M9 13h6M9 17h3"/>
    
@break

@case('link')

        <path d="M10 13a4 4 0 0 0 6 0l4-4a4 4 0 0 0-6-6l-2 2"/>
        <path d="M14 11a4 4 0 0 0-6 0l-4 4a4 4 0 0 0 6 6l2-2"/>
    
@break

@case('car')

        <path d="m5 10 2-6h10l2 6"/>
        <rect x="3" y="10" width="18" height="8" rx="2"/>
        <path d="M5 18v3M19 18v3M7 14h2M15 14h2"/>
    
@break

@case('settings')

        <circle cx="12" cy="12" r="3"/>
        <path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>
        <circle cx="12" cy="12" r="7"/>
    
@break

    
@case('store')
    <path d="M3 9l2-6h14l2 6"/>
    <path d="M3 9a3 3 0 0 0 6 0
             a3 3 0 0 0 6 0
             a3 3 0 0 0 6 0"/>
    <path d="M5 12v9h14v-9M9 21v-6h6v6"/>
@break

@case('chair')
    <path d="M6 12V7a3 3 0 0 1 3-3h6
             a3 3 0 0 1 3 3v5"/>
    <path d="M6 11a3 3 0 0 0-4 3v3
             h20v-3a3 3 0 0 0-4-3"/>
    <path d="M6 12v3h12v-3M5 17v3M19 17v3"/>
@break

@case('check')
    <circle cx="12" cy="12" r="9"/>
    <path d="m8 12 3 3 5-6"/>
@break

@case('plus')
    <path d="M12 5v14M5 12h14"/>
@break

@case('arrow-right')
    <path d="M4 12h16m-6-6 6 6-6 6"/>
@break

@default
        <rect x="4" y="4" width="16" height="16" rx="3"/>
        <path d="M8 9h8M8 15h8"/>
    @endswitch
</svg>
