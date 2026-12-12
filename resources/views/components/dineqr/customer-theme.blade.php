
@props(['restaurant', 'preview' => false])

@php
    $theme = $restaurant->themeSetting()->first();

    $defaults = [
        'primary_color' => '#171717',
        'secondary_color' => '#f4f4f5',
        'background_color' => '#ffffff',
        'text_color' => '#27272a',
        'heading_color' => '#171717',
        'price_color' => '#171717',
        'header_bg_color' => '#ffffff',
        'header_text_color' => '#171717',
        'category_bg_color' => '#f4f4f5',
        'category_text_color' => '#171717',
        'button_bg_color' => '#171717',
        'button_text_color' => '#ffffff',
        'muted_text_color' => '#71717a',
    ];

    $settings = [];

    foreach ($defaults as $key => $default) {
        $value = $theme?->{$key};

        $settings[$key] = is_string($value)
            && preg_match('/^#[0-9a-fA-F]{6}$/D', $value)
            ? $value : $default;
    }

    foreach ([
        'font_size_base' => 16,
        'heading_font_size' => 24,
        'description_font_size' => 14,
        'logo_size' => 60,
        'font_weight' => 400,
        'background_opacity' => 1,
        'left_width' => 50,
    ] as $key => $default) {
        $settings[$key] = $theme?->{$key} ?? $default;
    }

    $settings['font_family'] = $theme?->font_family ?? 'system';
    $settings['layout_mode'] = $theme?->layout_mode ?? 'full';

    $path = $theme?->background_image;
    $prefix = 'dineqr/themes/'.$restaurant->id.'/';

    $settings['background_url'] =
        is_string($path)
        && str_starts_with($path, $prefix)
        && preg_match(
            '/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/iD',
            substr($path, strlen($prefix))
        )
        ? asset('storage/'.$path) : null;

    $settings['logo_alignment'] = $theme?->logo_alignment ?? 'center';
    $settings['logo_card'] = (int) ($theme?->logo_card ?? 0);
    $settings['customer_layout'] = in_array($theme?->customer_layout, ['clean', 'premium', 'visual'], true) ? $theme->customer_layout : 'clean';
    $settings['preview'] = (bool) $preview;
@endphp

<meta name="dineqr-theme"
      content="{{ json_encode($settings, JSON_THROW_ON_ERROR) }}">

<link rel="stylesheet"
      href="{{ asset('css/dineqr/completion-theme.css') }}?v=9-design">
<link rel="stylesheet" href="{{ asset('css/dineqr/customer-layouts.css') }}?v=9-design">

<link rel="stylesheet"
      href="{{ asset('css/dineqr/customer-language.css') }}">

<script defer
        src="{{ asset('js/dineqr/completion-theme.js').'?v=9-design' }}"></script>
