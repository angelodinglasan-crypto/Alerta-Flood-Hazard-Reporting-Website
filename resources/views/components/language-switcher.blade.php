<nav class="language-switcher" aria-label="{{ __('Language') }}"
    style="display:flex;align-items:center;gap:8px;white-space:nowrap;">
    <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}"
        @if (app()->isLocale('en')) aria-current="page" @endif
        aria-label="English" style="color:inherit;opacity:{{ app()->isLocale('en') ? '1' : '.65' }};font-size:13px;font-weight:700;text-decoration:none;">EN</a>
    <span aria-hidden="true" style="opacity:.45;">|</span>
    <a href="{{ request()->fullUrlWithQuery(['lang' => 'fil']) }}"
        @if (app()->isLocale('fil')) aria-current="page" @endif
        aria-label="Filipino" style="color:inherit;opacity:{{ app()->isLocale('fil') ? '1' : '.65' }};font-size:13px;font-weight:700;text-decoration:none;">FIL</a>
</nav>
