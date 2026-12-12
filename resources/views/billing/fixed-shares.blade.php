<section class="dq-fixed-shares">
    <h3>{{ __('Fixed bill split') }}</h3>
    @if($shares->isNotEmpty())
        @foreach($shares as $share)
            <div class="dq-bill-line">
                <strong>{{ __('Share') }} {{ $share->number }}</strong>
                <span>{{ $billing->money((int)$share->amount_cents) }} {{ $currency }}</span>
                @if($share->paid_at)
                    <span class="status-pill pastel-green">{{ __('Paid') }}</span>
                @elseif($session->status === 'open')
                    <form method="POST" action="{{ route('restaurants.billing.shares.pay',[$restaurant->slug,$session->id,$share->id]) }}">
                        @csrf
                        <select name="method" aria-label="{{ __('Payment method') }}"><option value="cash">{{ __('Cash received') }}</option><option value="card">{{ __('External card payment') }}</option></select>
                        <button>{{ __('Record received payment') }}</button>
                    </form>
                @endif
            </div>
        @endforeach
        @if($session->status === 'open' && !$shares->contains(fn($s) => $s->paid_at !== null))
            <form method="POST" action="{{ route('restaurants.billing.shares.cancel',[$restaurant->slug,$session->id]) }}">@csrf<button class="secondary">{{ __('Cancel unpaid split') }}</button></form>
        @endif
    @elseif($session->status === 'open' && $canSettle && $remaining >= 2)
        <p class="muted">{{ __('Splitting locks new orders until settlement or cancellation. Record only funds received.') }}</p>
        <form method="POST" action="{{ route('restaurants.billing.shares.create',[$restaurant->slug,$session->id]) }}">
            @csrf
            <label>{{ __('Number of shares') }}<input type="number" name="parts" min="2" max="{{ min(20,$remaining) }}" value="2" required></label>
            <button>{{ __('Create fixed shares') }}</button>
        </form>
    @endif
</section>
