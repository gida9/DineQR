
@forelse($orders as $order)

<article class="dq-station-card dq-waiter-order"
         data-order-id="{{ $order->id }}">

    <div class="dq-waiter-order-heading">
        <strong>{{ $order->table?->name }}</strong>

        <span class="status-pill {{ $order->status === 'ready'
            ? 'pastel-green' : 'pastel-orange' }}">

            {{ __(ucfirst($order->status)) }}

        </span>
    </div>

    <p class="muted">{{ $order->code }}</p>

    @if($order->waiter_name)
        <p>Waiter: {{ $order->waiter_name }}</p>
    @endif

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

    @if($order->status === 'ready')

        <form method="POST"
              action="{{ isset($transitionUrl)
                  ? $transitionUrl($order)
                  : route('stations.transition', [
                      'waiter', $code, $order->id
                  ]) }}">

            @csrf

            <input type="hidden" name="status" value="served">

            <button>{{ __('Mark served') }}</button>

        </form>

    @endif

</article>

@empty

<p class="muted">No active orders.</p>

@endforelse
