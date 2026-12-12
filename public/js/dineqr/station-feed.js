(() => {
    const board = document.getElementById('station-feed');
    const state = document.getElementById('station-connection');

    if (!board) return;

    let busy = false;

    let soundEnabled = false;
    let audio = null;
    let initialized = false;

    const seen = new Set();

    const toggle = document.getElementById('dq-sound-toggle');

    function beep() {
        if (!audio || !soundEnabled || audio.state !== 'running') {
            return;
        }

        try {
            const oscillator = audio.createOscillator();
            const gain = audio.createGain();

            oscillator.type = 'sine';
            oscillator.frequency.value = 880;

            oscillator.connect(gain);
            gain.connect(audio.destination);

            const now = audio.currentTime;

            gain.gain.setValueAtTime(0.12, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);

            oscillator.start(now);
            oscillator.stop(now + 0.4);
        } catch {
            // Audio failure must not interrupt kitchen updates.
        }
    }

    toggle?.addEventListener('click', async () => {
        if (soundEnabled) {
            soundEnabled = false;
            toggle.textContent = 'Enable order sound';
            toggle.setAttribute('aria-pressed', 'false');
            return;
        }

        try {
            const Context = window.AudioContext || window.webkitAudioContext;

            if (!Context) throw new Error('Unsupported audio');

            audio ||= new Context();

            await audio.resume();

            soundEnabled = true;

            toggle.textContent = 'Mute order sound';
            toggle.setAttribute('aria-pressed', 'true');

            beep();

        } catch {
            soundEnabled = false;
            toggle.textContent = 'Sound unavailable — retry';
        }
    });

    function notifyNewOrders() {
        let fresh = false;

        board.querySelectorAll('[data-order-id]').forEach(card => {
            const id = card.dataset.orderId;

            if (!seen.has(id) &&
                card.dataset.orderState === 'pending') {

                fresh = true;
            }

            seen.add(id);
        });

        if (initialized && fresh) {
            beep();
        }

        initialized = true;
    }

    async function refresh() {
        if (busy) return;
        busy = true;

        try {
            const response = await fetch(board.dataset.url, {
                credentials: 'same-origin',
                cache: 'no-store',
                // Keeps Laravel from saving the feed as the "previous" page.
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!response.ok || response.redirected) {
                throw new Error('Disconnected');
            }

            board.innerHTML = await response.text();
            notifyNewOrders();
            state.textContent = 'Live — updates every 5 seconds';

        } catch {
            state.textContent = 'Disconnected — check access or connection';
            board.replaceChildren();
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
})();
