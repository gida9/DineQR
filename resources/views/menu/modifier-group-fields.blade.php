<div class="dq-modifier-fields">

    <label>
        {{ __('English name') }}
        <input name="name"
               maxlength="120"
               value="{{ $group?->name }}"
               required>
    </label>

    <label>
        {{ __('Arabic name') }}
        <input name="name_ar"
               maxlength="120"
               dir="rtl"
               value="{{ $group?->name_ar }}">
    </label>

    <label>
        {{ __('Minimum choices') }}
        <input name="min_choices"
               type="number"
               min="0" max="20"
               value="{{ $group?->min_choices ?? 0 }}"
               required>
    </label>

    <label>
        {{ __('Maximum choices') }}
        <input name="max_choices"
               type="number"
               min="1" max="20"
               value="{{ $group?->max_choices ?? 1 }}"
               required>
    </label>

    <label>
        {{ __('Sort order') }}
        <input name="sort_order"
               type="number"
               min="0" max="100000"
               value="{{ $group?->sort_order ?? 0 }}"
               required>
    </label>

</div>
