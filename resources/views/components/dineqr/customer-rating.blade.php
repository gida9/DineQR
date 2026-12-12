@props(['order', 'rating' => null])

@if($order->status === 'completed' &&
    in_array($order->source, ['qr', 'drive_thru'], true))

<link rel="stylesheet"
      href="{{ asset('css/dineqr/ratings.css') }}">

<section class="dq-rating-panel">

    @if($rating)

        <h3>{{ __('Thank you for your feedback.') }}</h3>

        <div class="dq-saved-stars"
             aria-label="{{ __('Rating') }}: {{ $rating->rating }}/5">
            @for($n = 1; $n <= 5; $n++)
                <span class="{{ $n <= $rating->rating ? 'selected' : '' }}">
                    &#9733;
                </span>
            @endfor
        </div>

        @if($rating->comment)
            <p class="dq-rating-comment">{{ $rating->comment }}</p>
        @endif

    @else

        <h3>{{ __('How was your experience?') }}</h3>

        <p class="muted">
            {{ __('Share your feedback with the restaurant.') }}
        </p>

        @error('rating')
            <p role="alert">{{ $message }}</p>
        @enderror

        @error('comment')
            <p role="alert">{{ $message }}</p>
        @enderror

        <form method="POST"
              class="dq-rating-form"
              action="{{ route(
                  'customer.rating.store',
                  $order->public_id
              ) }}">
            @csrf

            <fieldset>
                <legend>{{ __('Select your rating') }}</legend>

                <div class="dq-star-picker" data-star-picker>

                    @for($n = 1; $n <= 5; $n++)
                        <label data-star="{{ $n }}">

                            <input type="radio"
                                   name="rating"
                                   value="{{ $n }}"
                                   @checked((int) old('rating') === $n)
                                   required
                                   aria-label="{{ $n }}/5">

                            <span aria-hidden="true">&#9733;</span>
                        </label>
                    @endfor
                </div>
            </fieldset>

            <textarea
                name="comment"
                rows="3"
                maxlength="1000"
                aria-label="{{ __('Your feedback (optional)') }}"
                placeholder="{{ __('Your feedback (optional)') }}"
            >{{ old('comment') }}</textarea>

            <button type="submit">
                {{ __('Submit rating') }}
            </button>

        </form>

    @endif

</section>

<script src="{{ asset('js/dineqr/ratings.js') }}"
        defer></script>

@endif
