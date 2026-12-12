(() => {
    'use strict';

    document.addEventListener('click', event => {

        const opener = event.target.closest(
            '[data-open-modifier]'
        );

        if (opener) {
            const dialog = document.getElementById(
                opener.dataset.openModifier
            );

            if (dialog instanceof HTMLDialogElement) {
                dialog.showModal();
            }

            return;
        }

        const closer = event.target.closest(
            '[data-close-modifier]'
        );

        if (closer) {
            closer.closest('dialog')?.close();
        }
    });

    document.addEventListener('submit', event => {
        const form = event.target;

        if (
            form.matches('[data-confirm]') &&
            !window.confirm(form.dataset.confirm)
        ) {
            event.preventDefault();
        }
    });

    document.querySelectorAll('.dq-modifier-dialog')
        .forEach(dialog => {

            dialog.addEventListener('click', event => {
                if (event.target !== dialog) return;

                const rect = dialog.getBoundingClientRect();

                if (
                    event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom
                ) {
                    dialog.close();
                }
            });
        });

})();
