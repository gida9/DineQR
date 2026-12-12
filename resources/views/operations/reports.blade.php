@extends('layouts.workspace')
@section('title', __('Reports').' | DineQR')

@section('content')

<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">

<h1>{{ __('Reports') }}</h1>
<p class="muted">{{ __('Restaurant sales and collections.') }}</p>

<form method="GET" class="dq-filter-bar dq-report-filter">

    <label>{{ __('From') }}<input type="date" name="from" value="{{ $from }}">
    </label>

    <label>{{ __('To') }}<input type="date" name="to" value="{{ $to }}">
    </label>

    <button>{{ __('Apply') }}</button>

    <a class="button secondary"
       href="{{ route('restaurants.reports.export', [
           'restaurant' => $restaurant->slug,
           'from' => $from,
           'to' => $to,
       ]) }}">{{ __('Export selected period CSV') }}</a>

</form>

<div class="stats-grid dq-compact-kpis">

    <article class="stat-card">
        <div class="kpi-icon pastel-blue">
            <x-dineqr.icon name="orders"/>
        </div>
        <span>{{ __('Total orders') }}</span>
        <strong>{{ $count }}</strong>
    </article>

    <article class="stat-card">
        <div class="kpi-icon pastel-red">
            <x-dineqr.icon name="receipt"/>
        </div>
        <span>{{ __('Cancelled orders') }}</span>
        <strong>{{ $cancelled }}</strong>
    </article>

</div>

<div class="dq-report-panels">
<section class="dq-report-panel">
<h2>{{ __('Order revenue by currency') }}</h2>

@forelse($sales as $row)
    <article class="dq-finance-card">

        <strong>{{ $row->currency }}</strong>

        <p>{{ __('Order revenue:') }}
            {{ number_format((float) $row->gross_total, 2) }}
        </p>

        <p>{{ __('Paid against these orders:') }}
            {{ number_format((float) $row->paid_total, 2) }}
        </p>

        <p>{{ __('Outstanding:') }}
            {{ number_format(
                (float) $row->gross_total - (float) $row->paid_total,
                2
            ) }}
        </p>

    </article>
@empty
    <div class="dq-report-empty">
        <x-dineqr.icon name="chart"/>
        <p>{{ __('No order revenue during this period.') }}</p>
    </div>
@endforelse

</section>

<section class="dq-report-panel">
<h2>{{ __('Payments collected during period') }}</h2>

@forelse($payments as $payment)
    <article class="dq-finance-card dq-order-heading">
        <strong>{{ __(ucfirst($payment->method)) }}</strong>
        <span>
            {{ number_format((float) $payment->total, 2) }}
            {{ $payment->currency }}
        </span>
    </article>
@empty
    <div class="dq-report-empty">
        <x-dineqr.icon name="wallet"/>
        <p>{{ __('No collected payments.') }}</p>
    </div>
@endforelse

</section>

<section class="dq-report-panel">
<h2>{{ __('Best-selling products') }}</h2>

@forelse($products as $product)
    <article class="dq-finance-card dq-order-heading">
        <strong>{{ $product->name }}</strong>
        <span>{{ __(':count sold', ['count' => $product->quantity]) }}</span>
    </article>
@empty
    <div class="dq-report-empty">
        <x-dineqr.icon name="menu"/>
        <p>{{ __('No product sales.') }}</p>
    </div>
@endforelse

</section>
</div>

@endsection
