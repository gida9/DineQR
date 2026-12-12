@props(['order'])

<div id="dq-cart-completion"
     data-order-reference="{{ $order->public_id }}"
     hidden></div>

<script src="{{ asset('js/dineqr/cart-completion.js') }}"
        defer></script>
