@extends('layouts.workspace')

@section('title', __('Menu Builder').' | DineQR')

@section('content')
<link rel="stylesheet" href="{{ asset('css/dineqr/design-studio.css') }}">
<div class="dq-studio">
<div class="builder-heading">
    <div>
        <span class="eyebrow">{{ __('DESIGN & PUBLISHING') }}</span>
        <h1>{{ __('Menu Design Studio') }}</h1>
        <p class="muted">{{ __('One menu and one design for every table. Existing QR codes update automatically when you save.') }}</p>
    </div>

    <span class="status-pill {{ $restaurant->menu_published ? 'pastel-green' : 'pastel-orange' }}">
        {{ __($restaurant->menu_published ? 'Published' : 'Draft') }}
    </span>
</div>

<div class="builder-grid dq-studio-grid">
    <form class="panel builder-settings"
          method="POST"
          enctype="multipart/form-data"
          action="{{ route('restaurants.builder.update', $restaurant->slug) }}"
          id="menu-builder">

        @csrf
        @method('PUT')

        <h2>{{ __('Brand settings') }}</h2>
        <p class="muted">{{ __('Shared restaurant design · applies to all existing and future tables.') }}</p>

        <fieldset class="dq-layout-picker">
            <legend>{{ __('Customer layout') }}</legend>
            @foreach(['clean'=>'Classic Minimal','premium'=>'Signature Premium','visual'=>'Visual Experience'] as $key => $label)
                <label class="dq-layout-choice">
                    <input type="radio" name="customer_layout" value="{{ $key }}" data-theme-field="customer_layout" @checked(old('customer_layout', $theme?->customer_layout ?? 'clean') === $key)>
                    <span class="dq-layout-wire" data-wire="{{ $key }}" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    <strong>{{ __($label) }}</strong>
                </label>
            @endforeach
        </fieldset>
        <p class="muted">{{ __('Save design to apply the selected layout to all customer links.') }}</p>
        <div class="dq-image-grid">
            @foreach(['logo'=>['Restaurant logo','logo_path',2], 'menu_icon'=>['Menu button icon','menu_icon_path',2], 'background'=>['Background image','background_image',4]] as $input=>[$label,$column,$max])
                <div class="dq-studio-upload">
                    <strong>{{ __($label) }}</strong>
                    @if($theme?->{$column})
                        <img src="{{ asset('storage/'.$theme->{$column}) }}" alt="{{ __($label) }}">
                    @else
                        <x-dineqr.icon name="menu"/>
                    @endif
                    <small>{{ __('JPG, PNG, WebP · :max MB', ['max' => $max]) }}</small>
                    <input aria-label="{{ __($label) }}" type="file" name="{{ $input }}" accept="image/jpeg,image/png,image/webp">
                    @if($input !== 'logo')
                        <label><input type="checkbox" name="remove_{{ $input }}" value="1"> {{ __('Remove image') }}</label>
                    @endif
                </div>
            @endforeach
            <div>
                <label for="logo_size">{{ __('Logo size') }} <output data-range-output="logo_size"></output></label>
                <input type="range" id="logo_size" name="logo_size" min="30" max="120" value="{{ old('logo_size', $theme?->logo_size ?? 60) }}" data-theme-field="logo_size">
                <label>{{ __('Background opacity') }}</label>
                <input type="range" name="background_opacity" min="0" max="1" step="0.05" value="{{ $theme?->background_opacity ?? 1 }}" data-theme-field="background_opacity" required>
            </div>
        </div>

        <div class="dq-image-grid dq-logo-controls">
            <label>{{ __('Logo position') }}
                <select name="logo_alignment" data-theme-field="logo_alignment">
                    @foreach(['left'=>'Left','center'=>'Center','right'=>'Right'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('logo_alignment', $theme?->logo_alignment ?? 'center') === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('Logo background') }}
                <select name="logo_card" data-theme-field="logo_card">
                    <option value="0" @selected(!(bool) old('logo_card', $theme?->logo_card ?? false))>{{ __('Transparent') }}</option>
                    <option value="1" @selected((bool) old('logo_card', $theme?->logo_card ?? false))>{{ __('Header color') }}</option>
                </select>
            </label>
        </div>
        <details class="dq-setting-group" open><summary>{{ __('Colors') }}</summary>


        @php
            $colors = [
                'primary_color' => ['Primary color', '#171717'],
                'secondary_color' => ['Secondary color', '#e62297'],
                'background_color' => ['Background', '#ffffff'],
                'text_color' => ['Body text', '#18181b'],
                'header_bg_color' => ['Header background', '#ffffff'],
                'header_text_color' => ['Header text', '#171717'],
                'category_bg_color' => ['Category background', '#fce7f3'],
                'category_text_color' => ['Category text', '#a81569'],
                'heading_color' => ['Headings', '#171717'],
                'button_bg_color' => ['Buttons', '#171717'],
                'button_text_color' => ['Button text', '#ffffff'],
                'price_color' => ['Prices', '#059669'],
                'muted_text_color' => ['Descriptions', '#71717a'],
            ];
        @endphp

        <div class="color-grid">
            @foreach($colors as $field => [$label, $default])
                <div class="color-option">
                    <label for="{{ $field }}">{{ __($label) }}</label>

                    <div class="dq-color-control">
                    <input type="color"
                           id="{{ $field }}"
                           name="{{ $field }}"
                           value="{{ old($field, $theme?->{$field} ?? $default) }}"
                           data-theme-field="{{ $field }}">
                    <input type="text" class="dq-color-hex" data-color-hex="{{ $field }}" aria-label="{{ __($label) }} {{ __('hex value') }}" maxlength="7" value="{{ old($field, $theme?->{$field} ?? $default) }}">
                    </div>
                    <div class="dq-swatches">
                    @foreach(['white','black','pink','green','amber','cream'] as $swatch)
                        <button type="button" class="dq-swatch dq-swatch-{{ $swatch }}" data-swatch="{{ $swatch }}" data-color-target="{{ $field }}" aria-label="{{ __($label) }}: {{ __($swatch) }}"></button>
                    @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        </details>
        <details class="dq-setting-group"><summary>{{ __('Typography') }}</summary>

        <label>{{ __('Font family') }}</label>
        <select name="font_family" data-theme-field="font_family">
            @foreach(['system','serif','sans-serif','monospace'] as $font)
                <option value="{{ $font }}"
                    @selected(($theme?->font_family ?? 'system') === $font)>
                    {{ __(ucfirst($font)) }}
                </option>
            @endforeach
        </select>

        @foreach([
            'font_size_base' => ['Body size', 16, 12, 22],
            'heading_font_size' => ['Heading size', 24, 18, 48],
            'description_font_size' => ['Description size', 14, 12, 22],
        ] as $field => [$label, $default, $min, $max])
            <label>{{ __($label) }}</label>

            <output data-range-output="{{ $field }}"></output>
            <input type="range" name="{{ $field }}"
                   min="{{ $min }}" max="{{ $max }}"
                   value="{{ $theme?->{$field} ?? $default }}"
                   data-theme-field="{{ $field }}" required>
        @endforeach

        <label>{{ __('Font weight') }}</label>
        <select name="font_weight" data-theme-field="font_weight">
            @foreach([400,500,600,700] as $weight)
                <option value="{{ $weight }}"
                    @selected(($theme?->font_weight ?? 400) == $weight)>
                    {{ $weight }}
                </option>
            @endforeach
        </select>

        </details>
        <details class="dq-setting-group"><summary>{{ __('Layout') }}</summary>

        <label>{{ __('Menu layout') }}</label>
        <select name="layout_mode" data-theme-field="layout_mode">
            <option value="full" @selected(($theme?->layout_mode ?? 'full') === 'full')>
                {{ __('Full width') }}
            </option>

            <option value="split" @selected($theme?->layout_mode === 'split')>
                {{ __('Split layout') }}
            </option>
        </select>

        <label>{{ __('Category panel width (%)') }}</label>
        <input type="number" name="left_width"
               min="30" max="70"
               value="{{ $theme?->left_width ?? 40 }}"
               data-theme-field="left_width" required>

        </details>

        <div class="dq-studio-save">
            <button type="button" class="secondary" id="dq-reset-preview">{{ __('Reset preview') }}</button>
            <button class="form-action" type="submit">{{ __('Save design') }}</button>
        </div>
    </form>

    <section class="panel preview-panel dq-studio-preview">
        <div class="dq-studio-preview-head"><h2>{{ __('Live preview') }}</h2><span class="dq-live-dot">{{ __('Customer view') }}</span></div>
        <nav class="dq-studio-tabs" aria-label="{{ __('Preview screen') }}">
            @foreach(['landing'=>'Home','menu'=>'Menu','cart'=>'Cart','tracking'=>'Order','payment'=>'Pay'] as $key=>$label)
                <button type="button" data-studio-page="{{ $key }}" aria-pressed="{{ $key === 'landing' ? 'true' : 'false' }}">{{ __($label) }}</button>
            @endforeach
        </nav>
        <div class="dq-phone-frame">
            <iframe title="{{ __('Customer journey preview') }}" id="menu-preview" class="menu-preview" src="{{ route('restaurants.design-preview', $restaurant->slug) }}"></iframe>
        </div>
        <p class="muted dq-preview-note">{{ __('Restaurant-wide preview · example table label · no real orders or payments') }}</p>
    </section>
</div>

<details class="panel dq-publish-panel">
    <summary>{{ __('Menu publication & public link') }}</summary>
    <p class="muted">{{ __('The public link is for browsing. Table QR codes are created separately under Tables & QR Codes.') }}</p>
    <label>{{ __('Public menu URL') }}</label>
    <input readonly value="{{ route('customer.menu', $restaurant->slug) }}">

    <div class="action-row">
        <form method="POST"
              action="{{ route('restaurants.builder.publish', $restaurant->slug) }}">
            @csrf
            <input type="hidden" name="published"
                   value="{{ $restaurant->menu_published ? '0' : '1' }}">

            <button type="submit">
                {{ __($restaurant->menu_published ? 'Unpublish menu' : 'Publish menu') }}
            </button>
        </form>

        @if($restaurant->menu_published)
            <a class="button secondary"
               href="{{ route('customer.menu', $restaurant->slug) }}"
               target="_blank" rel="noopener">{{ __('Open published menu') }}</a>
        @endif
    </div>
</details>

</div>
<script src="{{ asset('js/dineqr/menu-builder.js').'?v=9-design' }}" defer></script>
@endsection
