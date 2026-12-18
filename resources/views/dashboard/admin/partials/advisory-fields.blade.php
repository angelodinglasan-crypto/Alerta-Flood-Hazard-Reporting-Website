@php
    $currentFormId = old('form_advisory_id', '');
    $usesOldInput = (string) $currentFormId === (string) ($advisory->id ?? '');
    $currentAudience = $usesOldInput ? old('audience_type', $advisory->audience_type ?? 'everyone') : ($advisory->audience_type ?? 'everyone');
    $currentType = $usesOldInput ? old('type', $advisory->type ?? 'advisory') : ($advisory->type ?? 'advisory');
    $currentBarangay = $usesOldInput ? old('audience_barangay', $advisory->audience_barangay ?? '') : ($advisory->audience_barangay ?? '');
    $currentSitio = $usesOldInput ? old('audience_sitio', $advisory->audience_sitio ?? '') : ($advisory->audience_sitio ?? '');
    $storedLanguage = $advisory->original_language ?? 'en';
    $currentSourceLanguage = $usesOldInput ? old('source_language', $storedLanguage) : $storedLanguage;
    $currentOriginalTitle = $usesOldInput
        ? old('title_original', $advisory->original_title ?? ($currentSourceLanguage === 'fil' ? ($advisory->title_fil ?? '') : ($advisory->title_en ?? '')))
        : ($advisory->original_title ?? ($currentSourceLanguage === 'fil' ? ($advisory->title_fil ?? '') : ($advisory->title_en ?? '')));
    $currentOriginalMessage = $usesOldInput
        ? old('body_original', $advisory->original_message ?? ($currentSourceLanguage === 'fil' ? ($advisory->body_fil ?? '') : ($advisory->body_en ?? '')))
        : ($advisory->original_message ?? ($currentSourceLanguage === 'fil' ? ($advisory->body_fil ?? '') : ($advisory->body_en ?? '')));
    $currentEnglishTitle = $usesOldInput ? old('title_en', $advisory->title_en ?? '') : ($advisory->title_en ?? '');
    $currentEnglishMessage = $usesOldInput ? old('body_en', $advisory->body_en ?? '') : ($advisory->body_en ?? '');
    $currentFilipinoTitle = $usesOldInput ? old('title_fil', $advisory->title_fil ?? '') : ($advisory->title_fil ?? '');
    $currentFilipinoMessage = $usesOldInput ? old('body_fil', $advisory->body_fil ?? '') : ($advisory->body_fil ?? '');
@endphp
<div class="form-grid">
    <div class="form-group">
        <label for="advisory-type-{{ $advisory->id ?? 'new' }}">{{ __('Message type') }}</label>
        <select id="advisory-type-{{ $advisory->id ?? 'new' }}" name="type" class="form-control" required>
            <option value="advisory" @selected($currentType === 'advisory')>{{ __('General advisory') }}</option>
            <option value="evacuation_order" @selected($currentType === 'evacuation_order')>{{ __('Evacuation order') }}</option>
            <option value="all_clear" @selected($currentType === 'all_clear')>{{ __('All clear') }}</option>
        </select>
    </div>
    <div class="form-group">
        <label for="advisory-audience-{{ $advisory->id ?? 'new' }}">{{ __('Audience') }}</label>
        <select id="advisory-audience-{{ $advisory->id ?? 'new' }}" name="audience_type" class="form-control" required>
            <option value="everyone" @selected($currentAudience === 'everyone')>{{ __('Everyone') }}</option>
            <option value="barangay" @selected($currentAudience === 'barangay')>{{ __('Specific Barangay') }}</option>
            <option value="sitio" @selected($currentAudience === 'sitio')>{{ __('Specific Sitio') }}</option>
        </select>
    </div>
    <div class="form-group" data-audience-field="barangay,sitio" @if (!in_array($currentAudience, ['barangay', 'sitio'], true)) hidden @endif>
        <label for="advisory-barangay-{{ $advisory->id ?? 'new' }}">{{ __('Barangay') }}</label>
        <select id="advisory-barangay-{{ $advisory->id ?? 'new' }}" name="audience_barangay" class="form-control">
            <option value="">{{ __('Select Barangay') }}</option>
            @foreach ($barangays as $barangay)
                <option value="{{ $barangay }}" @selected($currentBarangay === $barangay)>{{ $barangay }}</option>
            @endforeach
        </select>
        @error('audience_barangay') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group" data-audience-field="sitio" @if ($currentAudience !== 'sitio') hidden @endif>
        <label for="advisory-sitio-{{ $advisory->id ?? 'new' }}">{{ __('Sitio') }}</label>
        <input id="advisory-sitio-{{ $advisory->id ?? 'new' }}" name="audience_sitio" class="form-control" maxlength="100" value="{{ $currentSitio }}">
        @error('audience_sitio') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group">
        <label for="advisory-source-language-{{ $advisory->id ?? 'new' }}">{{ __('Original language') }}</label>
        <select id="advisory-source-language-{{ $advisory->id ?? 'new' }}" name="source_language" class="form-control" required>
            <option value="en" @selected($currentSourceLanguage === 'en')>{{ __('English') }}</option>
            <option value="fil" @selected($currentSourceLanguage === 'fil')>{{ __('Filipino') }}</option>
        </select>
    </div>
    <div class="form-group">
        <label for="advisory-original-title-{{ $advisory->id ?? 'new' }}">{{ __('Original title') }}</label>
        <input id="advisory-original-title-{{ $advisory->id ?? 'new' }}" name="title_original" class="form-control" maxlength="200" value="{{ $currentOriginalTitle }}" required>
        @error('title_original') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group full">
        <label for="advisory-original-message-{{ $advisory->id ?? 'new' }}">{{ __('Original message') }}</label>
        <textarea id="advisory-original-message-{{ $advisory->id ?? 'new' }}" name="body_original" class="form-control" rows="3" maxlength="10000" required>{{ $currentOriginalMessage }}</textarea>
        @error('body_original') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group">
        <label for="advisory-title-en-{{ $advisory->id ?? 'new' }}">{{ __('Title (English)') }}</label>
        <input id="advisory-title-en-{{ $advisory->id ?? 'new' }}" name="title_en" class="form-control advisory-translation" data-language="en" maxlength="200" value="{{ $currentEnglishTitle }}">
        @error('title_en') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group">
        <label for="advisory-title-fil-{{ $advisory->id ?? 'new' }}">{{ __('Title (Filipino)') }}</label>
        <input id="advisory-title-fil-{{ $advisory->id ?? 'new' }}" name="title_fil" class="form-control advisory-translation" data-language="fil" maxlength="200" value="{{ $currentFilipinoTitle }}">
        @error('title_fil') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group full">
        <label for="advisory-body-en-{{ $advisory->id ?? 'new' }}">{{ __('Message (English)') }}</label>
        <textarea id="advisory-body-en-{{ $advisory->id ?? 'new' }}" name="body_en" class="form-control advisory-translation" data-language="en" rows="3" maxlength="10000">{{ $currentEnglishMessage }}</textarea>
        @error('body_en') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <div class="form-group full">
        <label for="advisory-body-fil-{{ $advisory->id ?? 'new' }}">{{ __('Message (Filipino)') }}</label>
        <textarea id="advisory-body-fil-{{ $advisory->id ?? 'new' }}" name="body_fil" class="form-control advisory-translation" data-language="fil" rows="3" maxlength="10000">{{ $currentFilipinoMessage }}</textarea>
        @error('body_fil') <div class="error">{{ __($message) }}</div> @enderror
    </div>
    <input type="hidden" name="translation_reviewed" value="0" class="translation-reviewed">
    <div class="form-group full translation-status" role="status" aria-live="polite"></div>
</div>
