
<div class="dq-kitchen-grid">

@foreach([
    'pending' => 'New orders',
    'accepted' => 'Accepted',
    'preparing' => 'Preparing',
    'ready' => 'Ready'
] as $state => $title)

<section class="dq-station-column dq-kitchen-{{ $state }}">

    <h3>{{ $title }} ({{ $orders->where('status', $state)->count() }})</h3>

    @forelse($orders->where('status', $state) as $order)

        <article class="dq-station-card"
             data-order-id="{{ $order->id }}"
             data-order-state="{{ $order->status }}">

            <strong>{{ $order->code }}</strong>

            <div class="dq-kitchen-order-identity">

                <div class="dq-kitchen-table-name">
                    <x-dineqr.icon name="chair"/>
                    <strong>
                        {{ $order->source === 'drive_thru'
        ? 'Drive-Thru'
        : ($order->table?->name ?? 'Takeaway') }}
                    </strong>
                </div>

                <p class="muted">
                    @if($order->table)
                        Table code: {{ $order->table->code }}
                    @endif
                </p>

                @if($order->source === 'drive_thru')

                    <div class="dq-vehicle-info">
                        <x-dineqr.icon name="car"/>

                        <div>
                            <strong>{{ $order->car_type }}</strong>
                            <p>{{ $order->car_color }}</p>
                            <small>{{ $order->notes }}</small>
                        </div>
                    </div>

                @elseif($order->source === 'waiter')
                    <p class="dq-kitchen-waiter">
                        <x-dineqr.icon name="users"/>
                        Waiter: {{ $order->waiter_name ?: 'Unknown' }}
                    </p>
                @else
                    <p class="muted">
                        Source: {{ $order->source === 'qr'
                            ? 'Customer QR' : ucfirst($order->source) }}
                    </p>
                @endif

                <small class="muted">
                    {{ $order->created_at->diffForHumans() }}
                </small>

            </div>

            @foreach($order->items as $item)
                <div class="dq-station-item">
                    <x-dineqr.product-image
                        :path="$item->product?->restaurant_id === $order->restaurant_id
                            ? $item->product?->image_path : null"
                        :name="$item->name"/>

                    <div>
                        <strong>{{ $item->qty }} × {{ $item->name }}</strong>
                        <x-dineqr.order-modifiers :item="$item" :currency="$order->currency" :show-prices="false"/>
                        
                    </div>
                </div>
            @endforeach

            @php
                $next = match($state) {
                    'pending' => ['accepted', 'Accept order'],
                    'accepted' => ['preparing', 'Start preparing'],
                    'preparing' => ['ready', 'Mark ready'],
                    default => null,
                };
            @endphp

            @if($next)
                <form method="POST"
                      action="{{ isset($transitionUrl)
                          ? $transitionUrl($order)
                          : route('stations.transition', [
                              'kitchen', $code, $order->id
                          ]) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $next[0] }}">
                    <button>{{ $next[1] }}</button>
                </form>
            @else
                <span class="status-pill pastel-green">Ready for serving</span>
            @endif

        </article>
    @empty
        <p class="muted">No orders</p>
    @endforelse

</section>

@endforeach
</div>
