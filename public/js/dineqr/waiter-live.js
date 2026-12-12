
(() => {
    'use strict';

    const board = document.getElementById('dq-waiter-orders');
    const connection = document.getElementById('dq-waiter-connection');
    const sound = document.getElementById('dq-waiter-sound');
    const checkout = document.getElementById('customer-order');

    if (!board || !connection || !checkout) return;

    let busy = false;
    let initialized = false;
    let audio = null;
    let enabled = false;

    const notified = new Set();
    const states = ['available', 'occupied', 'reserved', 'disabled'];

    function beep() {
        if (!enabled || !audio || audio.state !== 'running') return;

        try {
            const oscillator = audio.createOscillator();
            const gain = audio.createGain();

            oscillator.frequency.value = 660;
            oscillator.connect(gain);
            gain.connect(audio.destination);

            gain.gain.setValueAtTime(0.12, audio.currentTime);
            gain.gain.exponentialRampToValueAtTime(
                0.001, audio.currentTime + 0.6
            );

            oscillator.start();
            oscillator.stop(audio.currentTime + 0.6);
        } catch {
            // Sound cannot block operations.
        }
    }

    sound?.addEventListener('click', async () => {

        if (enabled) {
            enabled = false;
            sound.textContent = 'Enable ready notifications';
            sound.setAttribute('aria-pressed', 'false');
            return;
        }

        try {
            const Audio = window.AudioContext ||
                window.webkitAudioContext;

            if (!Audio) throw new Error('Unsupported');

            audio ||= new Audio();
            await audio.resume();

            enabled = true;
            sound.textContent = 'Mute ready notifications';
            sound.setAttribute('aria-pressed', 'true');

            beep();

        } catch {
            enabled = false;
            sound.textContent = 'Sound unavailable — retry';
        }
    });

    function updateTables(rows) {

        const available = new Map(
            rows.map(row => [String(row.id), row.state])
        );

        checkout.querySelectorAll('[data-live-table]')
            .forEach(card => {

                const state = available.get(card.dataset.liveTable)
                    || 'disabled';

                if (!states.includes(state)) return;

                states.forEach(value => {
                    card.classList.remove('dq-table-' + value);
                });

                card.classList.add('dq-table-' + state);

                const label = card.querySelector('[data-table-status]');
                const radio = card.querySelector('input[type="radio"]');

                if (label) {
                    label.textContent =
                        state.charAt(0).toUpperCase() + state.slice(1);
                }

                if (radio) {
                    radio.disabled =
                        state === 'reserved' || state === 'disabled';

                    if (radio.disabled) radio.checked = false;
                }
            });
    }

    async function refresh() {

        if (busy || document.hidden) return;

        busy = true;

        try {
            const response = await fetch(board.dataset.feed, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if ([403, 404, 419].includes(response.status)) {
                checkout.hidden = true;

                board.replaceChildren();
                document.getElementById('dq-service-board')
                    ?.replaceChildren();
                connection.textContent = 'Access revoked or expired. Reload and sign in.';
                return;
            }

            if (!response.ok || response.redirected) {
                throw new Error('Connection failed');
            }

            const data = await response.json();

            updateTables(data.tables);


            board.innerHTML = data.orders_html;

            const services = document.getElementById('dq-service-board');

            if (services && typeof data.services_html === 'string') {
                services.innerHTML = data.services_html;
            }


            let fresh = false;

            data.ready_ids.forEach(id => {
                if (!notified.has(id)) fresh = true;
                notified.add(id);
            });

            if (initialized && fresh) beep();

            initialized = true;

            connection.textContent = 'Live — updates every 5 seconds';

        } catch {
            connection.textContent = 'Disconnected — displayed status may be outdated.';
        } finally {
            busy = false;
        }
    }

    board.addEventListener('submit', async event => {

        event.preventDefault();

        if (busy) return;
        busy = true;

        try {
            const form = event.target;

            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Update failed');
            }

        } catch {
            alert('Unable to update order.');
        } finally {
            busy = false;
            refresh();
        }
    });

    refresh();

    setInterval(refresh, 5000);

    const serviceBoard = document.getElementById('dq-service-board');

    serviceBoard?.addEventListener('submit', async event => {
        if (!event.target.matches('[data-service-resolve]')) return;

        event.preventDefault();

        if (busy) return;
        busy = true;

        try {
            const response = await fetch(event.target.action, {
                method: 'POST',
                body: new FormData(event.target),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok || response.redirected) {
                throw new Error('Service update failed');
            }

        } catch {
            connection.textContent = 'Unable to update service request.';
        } finally {
            busy = false;
            refresh();
        }
    });


    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
})();
