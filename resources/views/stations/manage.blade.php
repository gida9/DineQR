@extends('layouts.workspace')

@section('title', __('Access Links').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/access-management.css') }}">

<div class="dq-access-page">

    <header class="dq-access-heading">

        <div>
            <p class="dq-access-eyebrow">{{ __('Restaurant operations') }}</p>
            <h1>{{ __('Access Links') }}</h1>
            <p class="muted">
                {{ __('Manage independent kitchen and waiter screens.') }}
            </p>
        </div>

        <button type="button"
                data-create-station="kitchen">
            {{ __('+ Create access link') }}
        </button>

    </header>

    <div class="dq-access-overview">

        @foreach(['kitchen' => 'Kitchen', 'waiter' => 'Waiters'] as $kind => $label)

            @php
                $group = $links[$kind] ?? collect();

                $active = $group->filter(fn ($link) =>
                    $link->is_active &&
                    (!$link->expires_at ||
                    \Illuminate\Support\Carbon::parse(
                        $link->expires_at
                    )->isFuture())
                )->count();
            @endphp

            <section class="dq-access-summary">

                <span class="dq-access-icon dq-icon-{{ $kind }}">
                    <x-dineqr.icon :name="$kind"/>
                </span>

                <div class="dq-summary-body">
                    <strong>{{ __($label) }}</strong>
                    <small>{{ __(':count access links', ['count' => $group->count()]) }}</small>
                </div>

                <span class="dq-active-count">
                    {{ __(':count active', ['count' => $active]) }}
                </span>

            </section>

        @endforeach

    </div>

    @foreach($links as $kind => $group)

        <section class="dq-access-section">

            <header class="dq-section-heading">

                <div>
                    <h2>
                        {{ __($kind === 'kitchen'
                            ? 'Kitchen screens'
                            : 'Waiter accounts') }}
                    </h2>

                    <p class="muted">
                        {{ __(':count registered links', ['count' => $group->count()]) }}
                    </p>
                </div>

                <button type="button"
                        class="secondary"
                        data-create-station="{{ $kind }}">
                    + {{ __($kind === 'kitchen' ? 'Add kitchen' : 'Add waiter') }}
                </button>

            </header>

            <div class="dq-access-grid">

                @forelse($group as $link)

                    @php
                        $expired = $link->expires_at &&
                            \Illuminate\Support\Carbon::parse(
                                $link->expires_at
                            )->isPast();

                        $enabled = $link->is_active && !$expired;

                        $url = route(
                            'stations.open',
                            [$kind, $link->code]
                        );
                    @endphp

                    <article class="dq-access-card">

                        <div class="dq-card-heading">

                            <span class="dq-access-icon dq-icon-{{ $kind }}">
                                <x-dineqr.icon :name="$kind"/>
                            </span>

                            <div class="dq-access-name">
                                <h3>{{ $link->name }}</h3>
                                <small>{{ __(ucfirst($kind).' station') }}</small>
                            </div>

                            <span class="dq-access-status {{ $enabled ? 'is-active' : 'is-disabled' }}">
                                {{ __($expired
                                    ? 'Expired'
                                    : ($enabled ? 'Active' : 'Disabled')) }}
                            </span>

                        </div>

                        <div class="dq-access-link">

                            <label>{{ __('Private access URL') }}</label>

                            <div class="dq-copy-row">

                                <input type="text"
                                       readonly
                                       aria-label="{{ __('Station URL') }}"
                                       value="{{ $url }}">

                                <button type="button"
                                        class="secondary"
                                        data-copy-link>
                                    {{ __('Copy') }}
                                </button>

                            </div>

                        </div>

                        @if($enabled)

                            <a class="button dq-open-station"
                               href="{{ $url }}"
                               target="_blank"
                               rel="noopener noreferrer">
                                {{ __($kind === 'kitchen' ? 'Open kitchen' : 'Open waiter') }}
                            </a>

                            <div class="dq-card-actions">

                                <button type="button"
                                        class="secondary"
                                        data-reset-password
                                        data-station-name="{{ $link->name }}"
                                        data-reset-url="{{ route(
                                            'restaurants.stations.password',
                                            [$restaurant->slug, $kind, $link->id]
                                        ) }}">
                                    {{ __('Reset password') }}
                                </button>

                                <form method="POST"
                                      data-disable-station
                                      action="{{ route(
                                          'restaurants.stations.disable',
                                          [$restaurant->slug, $kind, $link->id]
                                      ) }}">
                                    @csrf

                                    <button class="dq-disable-button">
                                        {{ __('Disable') }}
                                    </button>

                                </form>

                            </div>

                        @endif

                    </article>

                @empty

                    <div class="dq-access-empty">

                        <span class="dq-access-icon dq-icon-{{ $kind }}">
                            <x-dineqr.icon :name="$kind"/>
                        </span>

                        <strong>{{ __($kind === 'kitchen' ? 'No kitchen links yet' : 'No waiter links yet') }}</strong>

                        <p class="muted">
                            {{ __('Create a password-protected access link.') }}
                        </p>

                        <button type="button"
                                class="secondary"
                                data-create-station="{{ $kind }}">
                            + {{ __($kind === 'kitchen' ? 'Create kitchen link' : 'Create waiter link') }}
                        </button>

                    </div>

                @endforelse

            </div>

        </section>

    @endforeach

</div>

<dialog id="dq-create-station" class="dq-access-dialog">

    <div class="dq-dialog-heading">
        <h2>{{ __('Create access link') }}</h2>
        <button type="button"
                class="secondary"
                data-close-dialog
                aria-label="{{ __('Close') }}">×</button>
    </div>

    <p class="muted">
        Create a separate, password-protected station.
    </p>

    <form method="POST"
          action="{{ route(
              'restaurants.stations.create',
              $restaurant->slug
          ) }}">

        @csrf

        <label>Station type
            <select name="kind" required>
                <option value="kitchen">{{ __('Kitchen') }}</option>
                <option value="waiter">{{ __('Waiter') }}</option>
            </select>
        </label>

        <label>{{ __('Display name') }}
            <input name="name"
                   required
                   maxlength="100"
                   placeholder="Main Kitchen or Waiter name">
        </label>

        <label>{{ __('Password') }}
            <input type="password"
                   name="password"
                   autocomplete="new-password"
                   minlength="8"
                   maxlength="72"
                   required>
        </label>

        <small class="muted">
            Use at least 8 characters.
        </small>

        <div class="dq-dialog-actions">

            <button type="button"
                    class="secondary"
                    data-close-dialog>
                {{ __('Cancel') }}
            </button>

            <button type="submit">
                {{ __('Create link') }}
            </button>

        </div>

    </form>

</dialog>

<dialog id="dq-reset-station" class="dq-access-dialog">

    <div class="dq-dialog-heading">
        <h2>{{ __('Reset password') }}</h2>

        <button type="button"
                class="secondary"
                data-close-dialog
                aria-label="{{ __('Close') }}">×</button>
    </div>

    <p id="dq-reset-name"></p>

    <p class="muted">
        {{ __('Existing station sessions will require authentication again.') }}
    </p>

    <form method="POST" id="dq-reset-form">

        @csrf

        <label>{{ __('New password') }}
            <input type="password"
                   name="password"
                   autocomplete="new-password"
                   minlength="8"
                   maxlength="72"
                   required>
        </label>

        <div class="dq-dialog-actions">

            <button type="button"
                    class="secondary"
                    data-close-dialog>
                {{ __('Cancel') }}
            </button>

            <button type="submit">
                {{ __('Save password') }}
            </button>

        </div>

    </form>

</dialog>

<script defer
        src="{{ asset('js/dineqr/access-management.js') }}">
</script>

@endsection
