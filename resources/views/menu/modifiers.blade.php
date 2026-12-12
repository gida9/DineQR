@extends('layouts.workspace')

@section('title', __('Product options').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/modifiers.css') }}">

<script src="{{ asset('js/dineqr/modifiers-admin.js') }}"
        defer></script>

<div class="dq-modifier-heading">

    <div>
        <h1>{{ __('Product options') }}</h1>

        <p class="muted">
            {{ app()->getLocale() === 'ar'
                ? ($product->name_ar ?: $product->name)
                : $product->name }}

            · {{ $restaurant->currency }}
            {{ $product->price }}
        </p>
    </div>

    <div class="dq-modifier-actions">

        <a class="button secondary"
           href="{{ route(
               'restaurants.menu.index',
               $restaurant->slug
           ) }}">
            {{ __('Back to menu') }}
        </a>

        <button type="button"
                data-open-modifier="create-modifier-group">
            + {{ __('Add option group') }}
        </button>

    </div>

</div>

<div class="notice">
    {{ __('Activate a group to make its options available in ordering channels.') }}
</div>

<div class="stats-grid dq-compact-kpis">

    <article class="stat-card">
        <div class="kpi-icon pastel-blue">
            <x-dineqr.icon name="menu"/>
        </div>

        <span>{{ __('Option groups') }}</span>
        <strong>{{ $groups->count() }}</strong>
    </article>

    <article class="stat-card">
        <div class="kpi-icon pastel-pink">
            <x-dineqr.icon name="menu"/>
        </div>

        <span>{{ __('Options') }}</span>
        <strong>{{ $groups->sum(fn ($g) => $g->options->count()) }}</strong>
    </article>

</div>

<dialog class="dq-modifier-dialog" id="create-modifier-group">

    <div class="dq-modifier-heading">
        <h2>{{ __('Add option group') }}</h2>

        <button type="button"
                class="secondary"
                data-close-modifier>
            &times;
        </button>
    </div>

    <form method="POST"
          action="{{ route(
              'restaurants.modifiers.groups.store',
              [$restaurant->slug, $product->id]
          ) }}">
        @csrf

        @include('menu.modifier-group-fields', ['group' => null])

        <button class="form-action">
            {{ __('Add option group') }}
        </button>
    </form>

</dialog>

<div class="dq-modifier-grid">

@forelse($groups as $group)

    <section class="dq-modifier-card">

        <header class="dq-modifier-heading">

            <div>
                <h2>{{ $group->name }}</h2>
                <p class="muted">{{ $group->name_ar }}</p>
            </div>

            <span class="status-pill {{ $group->is_active
                ? 'pastel-green' : 'pastel-yellow' }}">
                {{ $group->is_active
                    ? __('Active')
                    : __('Inactive') }}
            </span>

        </header>

        <div class="dq-modifier-tags">

            <span class="status-pill pastel-blue">
                {{ $group->min_choices > 0
                    ? __('Required')
                    : __('Optional') }}
            </span>

            <span class="status-pill pastel-pink">
                {{ $group->max_choices === 1
                    ? __('Single choice')
                    : __('Multiple choices') }}
            </span>

            <small class="muted">
                {{ __('Minimum choices') }}:
                {{ $group->min_choices }}

                ·

                {{ __('Maximum choices') }}:
                {{ $group->max_choices }}
            </small>

        </div>

        <div class="dq-modifier-options">

            @forelse($group->options as $option)

                <div class="dq-modifier-option">

                    <div class="dq-modifier-name">
                        <strong>{{ $option->name }}</strong>
                        <small class="muted">
                            {{ $option->name_ar }}
                        </small>
                    </div>

                    <strong class="dq-modifier-price">
                        +{{ number_format(
                            $option->price_cents / 100, 2
                        ) }}
                        {{ $restaurant->currency }}
                    </strong>

                    <span class="status-pill {{ $option->is_active
                        ? 'pastel-green' : 'pastel-red' }}">
                        {{ $option->is_active
                            ? __('Active') : __('Inactive') }}
                    </span>

                    <button type="button"
                            class="secondary"
                            data-open-modifier="option-{{ $option->id }}">
                        {{ __('Edit') }}
                    </button>

                </div>

                <dialog class="dq-modifier-dialog"
                        id="option-{{ $option->id }}">

                    <div class="dq-modifier-heading">
                        <h2>{{ __('Edit option') }}</h2>

                        <button type="button"
                                class="secondary"
                                data-close-modifier>
                            &times;
                        </button>
                    </div>

                    <form method="POST"
                          action="{{ route(
                              'restaurants.modifiers.options.update',
                              [
                                  $restaurant->slug,
                                  $product->id,
                                  $group->id,
                                  $option->id
                              ]
                          ) }}">
                        @csrf
                        @method('PUT')

                        @include('menu.modifier-option-fields')

                        <button class="form-action">
                            {{ __('Save') }}
                        </button>

                    </form>

                    @unless($group->is_active)

                        <form method="POST"
                              class="dq-modifier-remove"
                              data-confirm="{{ __('Remove this option?') }}"
                              action="{{ route(
                                  'restaurants.modifiers.options.destroy',
                                  [
                                      $restaurant->slug,
                                      $product->id,
                                      $group->id,
                                      $option->id
                                  ]
                              ) }}">
                            @csrf
                            @method('DELETE')

                            <button class="secondary">
                                {{ __('Remove') }}
                            </button>
                        </form>

                    @endunless

                </dialog>

            @empty

                <p class="muted">
                    {{ __('No options yet.') }}
                </p>

            @endforelse

        </div>

        <footer class="dq-modifier-actions">

            <form method="POST"
                  class="dq-modifier-status-form"
                  data-confirm="{{ $group->is_active
                      ? __('Deactivate this option group?')
                      : __('Activate this option group?') }}"
                  action="{{ route(
                      'restaurants.modifiers.groups.status',
                      [
                          $restaurant->slug,
                          $product->id,
                          $group->id
                      ]
                  ) }}">

                @csrf
                @method('PATCH')

                <input type="hidden"
                       name="is_active"
                       value="{{ $group->is_active ? 0 : 1 }}">

                <button type="submit"
                        class="{{ $group->is_active
                            ? 'secondary dq-modifier-disable'
                            : 'dq-modifier-enable' }}">
                    {{ $group->is_active
                        ? __('Deactivate')
                        : __('Activate') }}
                </button>

            </form>


            <button type="button"
                    data-open-modifier="add-option-{{ $group->id }}">
                + {{ __('Add option') }}
            </button>

            <button type="button"
                    class="secondary"
                    data-open-modifier="group-{{ $group->id }}">
                {{ __('Edit option group') }}
            </button>

        </footer>

    </section>

    <dialog class="dq-modifier-dialog"
            id="add-option-{{ $group->id }}">

        <div class="dq-modifier-heading">

            <h2>{{ __('Add option') }}</h2>

            <button type="button"
                    class="secondary"
                    data-close-modifier>
                &times;
            </button>

        </div>

        <form method="POST"
              action="{{ route(
                  'restaurants.modifiers.options.store',
                  [$restaurant->slug, $product->id, $group->id]
              ) }}">
            @csrf

            @include(
                'menu.modifier-option-fields',
                ['option' => null]
            )

            <button class="form-action">
                {{ __('Add option') }}
            </button>
        </form>

    </dialog>

    <dialog class="dq-modifier-dialog"
            id="group-{{ $group->id }}">

        <div class="dq-modifier-heading">

            <h2>{{ __('Edit option group') }}</h2>

            <button type="button"
                    class="secondary"
                    data-close-modifier>
                &times;
            </button>

        </div>

        <form method="POST"
              action="{{ route(
                  'restaurants.modifiers.groups.update',
                  [$restaurant->slug, $product->id, $group->id]
              ) }}">

            @csrf
            @method('PUT')

            @include('menu.modifier-group-fields')

            <button class="form-action">
                {{ __('Save') }}
            </button>

        </form>

        @unless($group->is_active)

            <form method="POST"
                  class="dq-modifier-remove"
                  data-confirm="{{ __('Remove this group and its options?') }}"
                  action="{{ route(
                      'restaurants.modifiers.groups.destroy',
                      [$restaurant->slug, $product->id, $group->id]
                  ) }}">

                @csrf
                @method('DELETE')

                <button class="secondary">
                    {{ __('Remove option group') }}
                </button>

            </form>

        @endunless

    </dialog>

@empty

    <div class="dq-modifier-empty">
        <x-dineqr.icon name="menu"/>

        <h3>{{ __('No option groups yet.') }}</h3>

        <p class="muted">
            {{ __('Create sizes, extras and choices for this product.') }}
        </p>

        <button type="button"
                data-open-modifier="create-modifier-group">
            + {{ __('Add option group') }}
        </button>
    </div>

@endforelse

</div>

@endsection
