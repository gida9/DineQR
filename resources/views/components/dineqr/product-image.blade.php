@props(['path' => null, 'name' => 'Product'])

<span {{ $attributes->merge(['class' => 'dq-product-thumbnail']) }}>

    @if($path)
        <img src="{{ asset('storage/'.$path) }}"
             alt="{{ $name }}"
             loading="lazy">
    @else
        <span class="dq-product-placeholder pastel-pink">
            <x-dineqr.icon name="menu"/>
        </span>
    @endif

</span>
