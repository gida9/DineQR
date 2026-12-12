@extends('layouts.workspace')
@section('title', __('Payments').' | DineQR')

@section('content')

<link rel="stylesheet" href="{{ asset('css/dineqr/billing.css') }}">

<h1>{{ __('Payment History') }}</h1>
<p class="muted">{{ __('Recorded restaurant payment transactions.') }}</p>

<div class="dq-order-list">
    @forelse($payments as $payment)
        <article class="dq-finance-card">
            <strong>{{ $payment->code }}</strong>

            <p class="muted">
                {{ ucfirst($payment->source) }}
                · {{ $payment->paid_at }}
            </p>

            <strong class="dq-money">
                {{ $payment->amount }} {{ $payment->currency }}
            </strong>

            <p>Method: {{ __(ucfirst($payment->method)) }}</p>
            <p>Status: {{ __(ucfirst($payment->status)) }}</p>
            <p>Refunded: {{ $payment->refunded_amount }}</p>
            <p class="muted">{{ $payment->reference }}</p>
        </article>
    @empty
        <p class="muted">{{ __('No transactions found.') }}</p>
    @endforelse
</div>

{{ $payments->links() }}

@endsection
