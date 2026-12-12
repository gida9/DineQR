@extends('layouts.workspace')

@section('title', __('Restaurant Settings').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/administration.css') }}">

<link rel="stylesheet"
      href="{{ asset('css/dineqr/restaurant-brand.css') }}">

<h1>{{ __('Restaurant Settings') }}</h1>
<p class="muted">{{ __('Manage your restaurant identity and preferences.') }}</p>

<section class="panel dq-settings-brand">

    <x-dineqr.restaurant-brand :restaurant="$restaurant"/>

    <a class="button secondary"
       href="{{ route('restaurants.builder.edit', $restaurant->slug) }}">
        {{ __('Change logo & menu appearance') }}
    </a>

</section>

<section class="panel">

    <h2>{{ __('General information') }}</h2>

    <form method="POST"
          action="{{ route('restaurants.settings.update', $restaurant->slug) }}">

        @csrf
        @method('PUT')

        <div class="field-grid">

            <label>{{ __('Restaurant name') }}
                <input name="name"
                       value="{{ old('name', $restaurant->name) }}"
                       required maxlength="120">
            </label>

            <label>{{ __('Arabic name') }}
                <input name="name_ar" dir="rtl"
                       value="{{ old('name_ar', $restaurant->name_ar) }}"
                       maxlength="120">
            </label>

            <label>{{ __('Currency') }}
                <select name="currency">
                    @foreach(array_unique([
                        'SAR','AED','QAR','USD',$restaurant->currency
                    ]) as $currency)
                        <option value="{{ $currency }}"
                            @selected($restaurant->currency === $currency)>
                            {{ $currency }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>{{ __('Default language') }}
                <select name="locale">
                    <option value="en"
                        @selected($restaurant->locale === 'en')>
                        {{ __('English') }}
                    </option>
                    <option value="ar"
                        @selected($restaurant->locale === 'ar')>
                        {{ __('Arabic') }}
                    </option>
                </select>
            </label>

            <label>{{ __('Timezone') }}
                <select name="timezone">
                    @foreach(array_unique([
                        'Asia/Riyadh',
                        'Asia/Dubai',
                        'Asia/Qatar',
                        'Asia/Kuwait',
                        'Asia/Muscat',
                        'Asia/Bahrain',
                        'UTC',
                        $restaurant->timezone
                    ]) as $timezone)
                        <option value="{{ $timezone }}"
                            @selected($restaurant->timezone === $timezone)>
                            {{ $timezone }}
                        </option>
                    @endforeach
                </select>
            </label>

        </div>

        <label>{{ __('Description') }}
            <textarea name="description"
                      maxlength="2000">{{ old(
                          'description',
                          $restaurant->description
                      ) }}</textarea>
        </label>

        <button>{{ __('Save settings') }}</button>

    </form>

</section>

<section class="panel">

    <h2>{{ __('Menu publication') }}</h2>

    <span class="status-pill {{ $restaurant->menu_published
        ? 'pastel-green' : 'pastel-orange' }}">
        {{ __($restaurant->menu_published ? 'Published' : 'Draft') }}
    </span>

    <p class="muted">{{ __('Manage the public menu from Menu Builder.') }}</p>

    <a class="button secondary"
       href="{{ route('restaurants.builder.edit', $restaurant->slug) }}">
        {{ __('Manage publication') }}
    </a>

</section>

@endsection
