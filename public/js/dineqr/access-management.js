(() => {
    'use strict';

    const create = document.getElementById('dq-create-station');
    const reset = document.getElementById('dq-reset-station');

    document.addEventListener('click', async event => {

        const add = event.target.closest('[data-create-station]');

        if (add && create) {
            create.querySelector('form').reset();
            create.querySelector('[name=kind]').value =
                add.dataset.createStation;

            create.showModal();
            return;
        }

        const close = event.target.closest('[data-close-dialog]');

        if (close) {
            close.closest('dialog')?.close();
            return;
        }

        const password = event.target.closest('[data-reset-password]');

        if (password && reset) {
            const form = document.getElementById('dq-reset-form');
            const url = new URL(
                password.dataset.resetUrl,
                location.origin
            );

            if (url.origin !== location.origin) return;

            form.reset();
            form.action = url.href;

            document.getElementById('dq-reset-name').textContent =
                password.dataset.stationName;

            reset.showModal();
            return;
        }

        const copy = event.target.closest('[data-copy-link]');

        if (copy) {
            const input = copy.parentElement.querySelector('input');

            if (!input) return;

            try {
                await navigator.clipboard.writeText(input.value);
                copy.textContent = 'Copied';
            } catch {
                input.focus();
                input.select();
                copy.textContent = 'Press Cmd+C';
            }
        }
    });

    document.addEventListener('submit', event => {

        if (event.target.matches('[data-disable-station]')) {
            if (!window.confirm('Disable this station access?')) {
                event.preventDefault();
            }
        }
    });
})();
