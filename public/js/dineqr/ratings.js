(() => {
    'use strict';

    document.querySelectorAll('[data-star-picker]')
        .forEach(picker => {
            const labels = [...picker.querySelectorAll('[data-star]')];

            function update() {
                const checked = picker.querySelector(
                    'input[name="rating"]:checked'
                );

                const value = Number(checked?.value || 0);

                labels.forEach(label => {
                    label.classList.toggle(
                        'selected',
                        Number(label.dataset.star) <= value
                    );
                });
            }

            picker.addEventListener('change', update);
            update();
        });
})();
