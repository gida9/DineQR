(() => {
    'use strict';

    const body = document.body;

    const colors = [
        'primary_color', 'secondary_color', 'background_color',
        'text_color', 'header_bg_color', 'header_text_color',
        'category_bg_color', 'category_text_color', 'heading_color',
        'button_bg_color', 'button_text_color', 'price_color',
        'muted_text_color'
    ];

    const sizes = {
        font_size_base: [12, 22],
        heading_font_size: [18, 48],
        description_font_size: [12, 22],
        logo_size: [30, 120]
    };

    function apply(field, value) {
        const cssName = '--' + field.replaceAll('_', '-');

        if (colors.includes(field) && /^#[0-9a-f]{6}$/i.test(value)) {
            body.style.setProperty(cssName, value);
        }

        if (Object.hasOwn(sizes, field)) {
            const number = Number(value);
            const [min, max] = sizes[field];

            if (Number.isFinite(number) && number >= min && number <= max) {
                body.style.setProperty(cssName, number + 'px');
            }
        }

        if (field === 'font_family') {
            const fonts = {
                system: 'system-ui, sans-serif',
                serif: 'Georgia, serif',
                'sans-serif': 'Arial, sans-serif',
                monospace: 'monospace'
            };

            if (Object.hasOwn(fonts, value)) {
                body.style.setProperty('--font-family', fonts[value]);
            }
        }

        if (field === 'font_weight' && [400,500,600,700].includes(Number(value))) {
            body.style.setProperty('--font-weight', value);
        }

        if (field === 'layout_mode') {
            body.classList.toggle('split-layout', value === 'split');
        }

        if (field === 'left_width') {
            const n = Number(value);

            if (n >= 30 && n <= 70) {
                body.style.setProperty('--left-width', n + '%');
            }
        }

        if (field === 'background_opacity' && value !== '') {
            const n = Number(value);

            if (n >= 0 && n <= 1) {
                body.style.setProperty('--background-opacity', n);
            }
        }
    }

    for (const attribute of body.attributes) {
        if (attribute.name.startsWith('data-theme-')) {
            apply(
                attribute.name.slice(11).replaceAll('-', '_'),
                attribute.value
            );
        }
    }

    if (body.dataset.preview === '1') {
        window.addEventListener('message', event => {
            if (
                event.origin !== window.location.origin ||
                event.source !== window.parent ||
                event.data?.type !== 'dineqr-theme'
            ) {
                return;
            }

            apply(event.data.field, String(event.data.value));
        });
    }
})();
