<form method="POST"
      class="dq-customer-language"
      action="{{ route(
          'dineqr.language',
          app()->getLocale() === 'ar' ? 'en' : 'ar'
      ) }}">

    @csrf

    <button class="secondary"
            type="submit"
            aria-label="{{ __('Language') }}">

        {{ app()->getLocale() === 'ar' ? 'EN' : 'عربي' }}

    </button>

</form>
