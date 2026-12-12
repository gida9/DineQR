
(() => {
    'use strict';

    const meta = document.querySelector(
        'meta[name="dineqr-theme"]'
    );

    if (!meta || !document.body) return;

    let settings;

    try {
        settings = JSON.parse(meta.content);
    } catch {
        return;
    }

    const body = document.body;

    body.classList.add('dq-unified');
    const backdrop = document.createElement('div');
    backdrop.className = 'dq-theme-backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    body.prepend(backdrop);


    const colors = [
        'primary_color', 'secondary_color',
        'background_color', 'text_color',
        'heading_color', 'price_color',
        'header_bg_color', 'header_text_color',
        'category_bg_color', 'category_text_color',
        'button_bg_color', 'button_text_color',
        'muted_text_color'
    ];

    const limits = {
        font_size_base: [12, 22],
        heading_font_size: [18, 48],
        description_font_size: [12, 22],
        logo_size: [30, 120],
        background_opacity: [0, 1],
        left_width: [30, 70]
    };

    const fonts = {
        system: 'system-ui, sans-serif',
        serif: 'Georgia, serif',
        'sans-serif': 'Arial, sans-serif',
        monospace: 'monospace'
    };

    function apply(field, value) {
        const variable =
            '--dq-theme-' + field.replaceAll('_', '-');

        if (field === 'customer_layout') {
            if (['clean','premium','visual'].includes(value)) body.dataset.customerLayout = value;
            return;
        }
        if (field === 'logo_alignment') {
            if (['left','center','right'].includes(value)) body.dataset.logoAlignment = value;
            return;
        }
        if (field === 'logo_card') {
            body.classList.toggle('dq-logo-card', Number(value) === 1);
            return;
        }
        if (colors.includes(field)) {
            if (/^#[0-9a-f]{6}$/i.test(value)) {
                body.style.setProperty(variable, value);
            }
            return;
        }

        if (Object.hasOwn(limits, field)) {
            const [min, max] = limits[field];
            const n = Number(value);

            if (Number.isFinite(n)) {
                const suffix = field === 'background_opacity'
                    ? '' : field === 'left_width' ? '%' : 'px';

                body.style.setProperty(
                    variable,
                    Math.max(min, Math.min(max, n)) + suffix
                );
            }

            return;
        }

        if (field === 'font_family' &&
            Object.hasOwn(fonts, value)) {
            body.style.setProperty(variable, fonts[value]);
        }

        if (field === 'font_weight' &&
            [400,500,600,700].includes(Number(value))) {
            body.style.setProperty(variable, String(value));
        }

        if (field === 'layout_mode') {
            body.classList.toggle(
                'dq-theme-split',
                value === 'split'
            );
        }

        if (field === 'background_url' &&
            typeof value === 'string') {

            try {
                const url = new URL(value, location.origin);

                if (
                    url.origin === location.origin &&
                    /^\/storage\/dineqr\/themes\/\d+\/[a-z0-9_-]+\.(jpg|jpeg|png|webp)$/i
                        .test(url.pathname)
                ) {
                    body.style.setProperty(
                        '--dq-theme-image',
                        `url("${url.href}")`
                    );
                }
            } catch {}
        }
    }

    Object.entries(settings).forEach(
        ([key, value]) => apply(key, value)
    );

    if (settings.preview === true) {
        window.addEventListener('message', event => {

            if (
                event.origin !== location.origin ||
                event.source !== window.parent ||
                event.data?.type !== 'dineqr-theme' ||
                typeof event.data?.field !== 'string'
            ) return;

            apply(
                event.data.field.replaceAll('-', '_'),
                event.data.value
            );
        });
    }
})();
