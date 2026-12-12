@extends('layouts.workspace')

@section('title', __('Customer Ratings').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/ratings.css') }}">

<h1>{{ __('Customer Ratings') }}</h1>

<p class="muted">
    {{ __('Monitor customer satisfaction and feedback.') }}
</p>

<div class="stats-grid dq-compact-kpis">

    <article class="stat-card">
        <div class="kpi-icon pastel-yellow">
            <span class="dq-rating-kpi-star">&#9733;</span>
        </div>
        <span>{{ __('Average rating') }}</span>
        <strong>
            {{ $count ? number_format($average, 1).'/5' : '—' }}
        </strong>
    </article>

    <article class="stat-card">
        <div class="kpi-icon pastel-blue">
            <x-dineqr.icon name="users"/>
        </div>
        <span>{{ __('Total ratings') }}</span>
        <strong>{{ $count }}</strong>
    </article>

    <article class="stat-card">
        <div class="kpi-icon pastel-green">
            <x-dineqr.icon name="check"/>
        </div>
        <span>{{ __('Positive ratings') }}</span>
        <strong>
            {{ $count
                ? round(
                    (($distribution[4] ?? 0)
                    + ($distribution[5] ?? 0))
                    / $count * 100
                ).'%'
                : '—' }}
        </strong>
    </article>

</div>

<section class="dq-rating-admin-panel">
    <h2>{{ __('Rating distribution') }}</h2>

    @for($star = 5; $star >= 1; $star--)
        <div class="dq-rating-distribution">

            <span>{{ $star }} &#9733;</span>

            <progress
                value="{{ $distribution[$star] ?? 0 }}"
                max="{{ max(1, $count) }}"
                aria-label="{{ $star }}/5">
            </progress>

            <strong>{{ $distribution[$star] ?? 0 }}</strong>
        </div>
    @endfor
</section>

<section class="dq-rating-admin-panel">

    <div class="dq-rating-header">

        <h2>{{ __('Customer feedback') }}</h2>

        <form method="GET" class="dq-rating-filter">

            <select name="rating"
                    aria-label="{{ __('Rating') }}">

                <option value="">
                    {{ __('All ratings') }}
                </option>

                @for($n = 5; $n >= 1; $n--)
                    <option value="{{ $n }}"
                        @selected((string) request('rating') === (string) $n)>
                        {{ $n }} &#9733;
                    </option>
                @endfor

            </select>

            <button>{{ __('Apply') }}</button>

        </form>

    </div>

    @forelse($ratings as $item)

        <article class="dq-rating-review">

            <div class="dq-rating-review-header">

                <strong>{{ $item->order_code }}</strong>

                <small class="muted">
                    {{ \Illuminate\Support\Carbon::parse($item->created_at)
                        ->timezone($restaurant->timezone ?: 'Asia/Riyadh')
                        ->format('Y-m-d H:i') }}
                </small>

            </div>

            <div class="dq-saved-stars">
                @for($n = 1; $n <= 5; $n++)
                    <span class="{{ $n <= $item->rating ? 'selected' : '' }}">
                        &#9733;
                    </span>
                @endfor
            </div>

            @if($item->comment)
                <p class="dq-rating-comment">{{ $item->comment }}</p>
            @endif

        </article>

    @empty

        <div class="dq-ratings-empty">
            <x-dineqr.icon name="users"/>
            <p>{{ __('No customer ratings yet.') }}</p>
        </div>

    @endforelse

    {{ $ratings->links() }}

</section>

@endsection
