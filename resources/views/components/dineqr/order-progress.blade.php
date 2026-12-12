
@props(['order'])

@php
    $steps = [
        'pending' => 'Order received',
        'accepted' => 'Order accepted',
        'preparing' => 'Preparing your food',
        'ready' => 'Ready for collection',
        'served' => 'Order served',
        'completed' => 'Order completed',
    ];

    $keys = array_keys($steps);

    $position = array_search(
        $order->status,
        $keys,
        true
    );
@endphp

@if($order->status === 'cancelled')

    <div class="dq-order-cancelled">

        <x-dineqr.icon name="receipt"/>

        <strong>Order cancelled</strong>

        <p>Please contact restaurant staff.</p>

    </div>

@else

    <div class="dq-order-progress">

        @foreach($steps as $state => $label)

            @php
                $index = array_search($state, $keys, true);

                $stateClass = $position === false
                    ? 'waiting'
                    : ($index < $position
                        ? 'done'
                        : ($index === $position
                            ? 'current' : 'waiting'));
            @endphp

            <div class="dq-progress-step dq-progress-{{ $stateClass }}">

                <span class="dq-progress-icon">

                    @if($stateClass === 'done')

                        <x-dineqr.icon name="check"/>

                    @else

                        {{ $index + 1 }}

                    @endif

                </span>

                <span>{{ $label }}</span>

            </div>

        @endforeach

    </div>

@endif
