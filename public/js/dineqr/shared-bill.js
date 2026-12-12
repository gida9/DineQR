
(() => {
    'use strict';

    document.getElementById('dq-refresh-shared-bill')
        ?.addEventListener('click', () => {
            window.location.reload();
        });

    document.getElementById('dq-copy-bill-link')
        ?.addEventListener('click', async () => {

            const field = document.getElementById(
                'dq-shared-bill-link'
            );

            if (!field) return;

            try {
                await navigator.clipboard.writeText(field.value);

                const message = document.getElementById(
                    'dq-bill-copy-message'
                );

                if (message) {
                    message.textContent = 'Link copied.';
                }

            } catch {
                field.select();
            }
        });

    // Do not restore old private bill pages from browser cache.
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });

})();
