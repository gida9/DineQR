<div class="dq-service-heading">
    <h2>{{ __('Customer requests') }}</h2>
    <span class="status-pill pastel-orange">
        {{ $requests->count() }}
    </span>
</div>

@forelse($requests as $item)
    <article class="dq-service-card"
             data-service-id="{{ $item->id }}">

        <span class="dq-service-icon">
            <x-dineqr.icon
                :name="$item->type === 'bill' ? 'receipt' : 'waiter'"/>
        </span>

        <div class="dq-service-details">
            <strong>{{ $item->table_name }}</strong>
            <span>
                {{ $item->type === 'bill'
                    ? __('Request bill')
                    : __('Request waiter') }}
            </span>
            <small class="muted">
                {{ \Illuminate\Support\Carbon::parse($item->created_at)
                    ->diffForHumans() }}
            </small>
        </div>

        <form method="POST"
              data-service-resolve
              action="{{ isset($resolveUrl)
                  ? $resolveUrl($item)
                  : route(
                      'stations.services.resolve',
                      [$code, $item->id]
                  ) }}">
            @csrf
            <button type="submit">
                {{ __('Mark resolved') }}
            </button>
        </form>

    </article>
@empty
    <p class="muted">{{ __('No pending customer requests.') }}</p>
@endforelse
