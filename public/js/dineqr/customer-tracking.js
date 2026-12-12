
(() => {
    'use strict';

    const tracking = document.getElementById(
        'dq-customer-tracking'
    );

    if (!tracking) return;

    // Clear the cart only when the server has confirmed
    // the exact submitted reference.
    try {
        const keys = Object.keys(sessionStorage).filter(
            key => key.startsWith('dineqr.cart.v4:')
        );

        for (const key of keys) {

            const saved = JSON.parse(
                sessionStorage.getItem(key) || 'null'
            );

            if (
                saved &&
                saved.submittedReference ===
                    tracking.dataset.reference
            ) {
                sessionStorage.removeItem(key);
            }
        }
    } catch {
        // Tracking must continue when storage is unavailable.
    }

    const message = document.getElementById(
        'dq-tracking-message'
    );

    const terminal = [
        'cancelled',
        'completed'
    ].includes(tracking.dataset.status);

    document.getElementById('dq-refresh-order')
        ?.addEventListener('click', () => {
            window.location.reload();
        });

    if (terminal) {

        if (message) {
            message.textContent = 'Order closed.';
        }

        return;
    }

    if (message) {
        message.textContent =
            'Status refreshes every 10 seconds.';
    }

    setInterval(() => {

        if (!document.hidden) {
            window.location.reload();
        }

    }, 10000);

})();
