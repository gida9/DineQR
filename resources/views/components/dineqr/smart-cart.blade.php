@props(['restaurant', 'hidePanel' => false])

<link rel="stylesheet"
      href="{{ asset('css/dineqr/smart-cart.css') }}">

    <p id="dq-cart-notice"
       role="status"
       class="dq-cart-notice"
       hidden></p>

<section id="dq-smart-cart"
         class="dq-smart-cart" @if($hidePanel) hidden @endif
         data-labels="{{ json_encode([
             'add' => __('Add to cart'),
             'edit' => __('Edit'),
             'save' => __('Save changes'),
             'required' => __('Required'),
             'optional' => __('Optional'),
             'notes' => __('Special instructions'),
             'remove' => __('Remove'),
             'items' => __('Items'),
             'selected' => __('Selected quantity'),
             'empty' => __('Your cart is empty.'),
             'invalid' => __('Please select the required number of options.'),
             'limit' => __('Cart limit reached.'),
             'unavailable' => __('A selected option is unavailable.'),
             'changed' => __('Your cart has changed. Please review the current prices and options.'),
             'storage' => __('Unable to save the cart. Please enable browser storage.'),
             'decrease' => __('Decrease quantity'),
             'increase' => __('Increase quantity'),
         ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}">

    @unless(request()->query('step') === 'cart')
        <div class="dq-smart-cart-heading"><h2>{{ __('Your cart') }}</h2></div>
    @endunless



    <div id="dq-cart-lines"></div>

    <p id="dq-smart-cart-empty"
       class="muted">
        {{ __('Your cart is empty.') }}
    </p>

</section>

<dialog id="dq-product-dialog"
        class="dq-product-dialog"
        aria-labelledby="dq-product-dialog-title">

    <div class="dq-smart-cart-heading">
        <h2 id="dq-product-dialog-title"></h2>

        <button type="button"
                class="secondary dq-dialog-close"
                data-close-product-dialog
                aria-label="{{ __('Close') }}">
            &times;
        </button>
    </div>

    <img id="dq-detail-image" class="dq-detail-image" alt="" hidden>
    <p id="dq-detail-description" class="muted" hidden></p>
    <p id="dq-product-base-price"
       class="muted"></p>

    <div id="dq-product-groups"></div>

    <label class="dq-option-notes">
        {{ __('Special instructions') }}
        <textarea id="dq-product-notes"
                  maxlength="500"
                  rows="2"></textarea>
    </label>

    <div class="dq-dialog-quantity">
        <strong>{{ __('Quantity') }}</strong>

        <div class="dq-line-quantity">
            <button type="button"
                    class="secondary"
                    data-dialog-step="-1"
                    aria-label="{{ __('Decrease quantity') }}">
                −
            </button>

            <output id="dq-dialog-qty">1</output>

            <button type="button"
                    data-dialog-step="1"
                    aria-label="{{ __('Increase quantity') }}">
                +
            </button>
        </div>
    </div>

    <p id="dq-product-error"
       class="dq-cart-error"
       role="alert"
       hidden></p>

    <button type="button"
            id="dq-add-configured-product"
            class="dq-configured-add">

        <span>{{ __('Add to cart') }}</span>
        <strong id="dq-configured-total"></strong>

    </button>

</dialog>
