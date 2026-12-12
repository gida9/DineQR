
(() => {
    'use strict';

    document.querySelectorAll('.dq-image-upload').forEach(container => {
        const input = container.querySelector('input[type=file]');
        const image = container.querySelector('img');
        const icon = container.querySelector('svg');
        const message = container.querySelector('.dq-image-message');

        if (!input || !image || !message) return;

        const saved = image.getAttribute('src');
        const form = input.closest('form');
        const remove = form?.querySelector('[name=remove_image]');

        let revision = 0;

        function show(src) {
            image.hidden = !src;
            if (src) image.src = src;
            else image.removeAttribute('src');

            if (icon) icon.hidden = Boolean(src);
        }

        show(saved);

        image.addEventListener('error', () => {
            show(null);
            message.textContent = 'Image could not be displayed.';
        });

        remove?.addEventListener('change', () => {
            revision++;
            input.value = '';
            input.setCustomValidity('');

            show(remove.checked ? null : saved);

            message.textContent = remove.checked
                ? 'Image will be removed when saved.'
                : '';
        });

        input.addEventListener('change', () => {
            const id = ++revision;
            const file = input.files?.[0];

            input.setCustomValidity('');
            message.textContent = '';

            if (!file) {
                show(remove?.checked ? null : saved);
                return;
            }

            const allowed = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!allowed.includes(file.type) ||
                file.size > 2097152) {

                const error = file.size > 2097152
                    ? 'Image exceeds 2 MB. Please choose a smaller image.'
                    : 'Choose JPG, PNG or WEBP.';

                message.textContent = error;
                input.setCustomValidity(error);
                return;
            }

            const reader = new FileReader();

            reader.onload = () => {
                if (id !== revision) return;

                const probe = new Image();

                probe.onload = () => {
                    if (id !== revision) return;
                    if (remove) remove.checked = false;
                    show(reader.result);
                    message.textContent = 'Image ready — save product.';
                };

                probe.onerror = () => {
                    if (id !== revision) return;
                    input.setCustomValidity('Invalid image.');
                    message.textContent = 'Cannot decode image.';
                };

                probe.src = reader.result;
            };

            reader.onerror = () => {
                if (id !== revision) return;
                input.setCustomValidity('Cannot read image.');
                message.textContent = 'Cannot read image.';
            };

            reader.readAsDataURL(file);
        });
    });
})();
