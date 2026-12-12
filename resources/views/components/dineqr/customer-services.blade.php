@props(['token'])

<link rel="stylesheet"
      href="{{ asset('css/dineqr/customer-services.css') }}">

<section class="dq-customer-services">

    <h3>{{ __('Customer services') }}</h3>

    @if(session('dq_service_success'))
        <p class="dq-service-success" role="status">
            {{ session('dq_service_success') }}
        </p>
    @endif

    <div class="dq-service-actions">
        <form method="POST"
              action="{{ route('customer.service.request', $token) }}">
            @csrf
            <input type="hidden" name="type" value="waiter">
            <button type="submit" class="secondary">
                <x-dineqr.icon name="waiter"/>
                {{ __('Request waiter') }}
            </button>
        </form>

        <form method="POST"
              action="{{ route('customer.service.request', $token) }}">
            @csrf
            <input type="hidden" name="type" value="bill">
            <button type="submit" class="secondary">
                <x-dineqr.icon name="receipt"/>
                {{ __('Request bill') }}
            </button>
        </form>
    </div>

</section>
