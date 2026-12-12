
<dialog id="dq-review-dialog" class="dq-review-dialog">

    <section class="dq-review-panel">

        <h2>Review your order</h2>

        <div id="dq-review-items"></div>

        <div class="dq-review-total">
            <span>{{ __('Total') }}</span>
            <strong id="dq-review-total"></strong>
        </div>

        <p class="muted">
            Final prices and availability are verified by the server.
        </p>

        <div class="dq-review-actions">

            <button type="button"
                    id="dq-review-back"
                    class="secondary">
                Continue editing
            </button>

            <button type="button"
                    id="dq-review-confirm">
                Send order
            </button>

        </div>

    </section>

</dialog>

<script defer
        src="{{ asset('js/dineqr/cart-review.js') }}"></script>
