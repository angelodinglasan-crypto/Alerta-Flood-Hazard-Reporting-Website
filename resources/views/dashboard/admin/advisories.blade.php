@extends('layouts.app')

@section('page-title', __('Advisory Management'))

@section('content')
    <style>
        .advisories-page { display: grid; gap: 18px; }
        .panel, .advisory-card { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; }
        .panel h1, .panel h2 { color: var(--primary-blue); margin-bottom: 10px; }
        .panel h1 { font-size: 22px; }
        .panel h2 { font-size: 17px; }
        .panel p, .advisory-meta, .empty-state { color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 15px; }
        .form-group { min-width: 0; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; }
        .form-control { border: 1px solid var(--border-color); border-radius: 6px; font: inherit; font-size: 13px; padding: 9px 10px; width: 100%; }
        .form-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .button { border: 0; border-radius: 6px; cursor: pointer; font: inherit; font-size: 12px; font-weight: 700; padding: 9px 12px; }
        .button-primary { background: var(--accent-blue); color: white; }
        .button-muted { background: #E5E7EB; color: #1F2937; }
        .button-danger { background: #FEE2E2; color: #991B1B; }
        .message { border-radius: 6px; padding: 12px; }
        .message-success { background: #DEF7EC; color: #03543F; }
        .message-error { background: #FEF2F2; color: #991B1B; }
        .error { color: #B91C1C; font-size: 12px; margin-top: 4px; }
        .advisory-list { display: grid; gap: 12px; }
        .advisory-card { border-left: 4px solid var(--accent-blue); }
        .advisory-card.archived { border-left-color: #9CA3AF; }
        .advisory-heading { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 8px 14px; justify-content: space-between; }
        .advisory-title { color: var(--primary-blue); font-size: 14px; font-weight: 700; }
        .advisory-card details { border-top: 1px solid var(--border-color); margin-top: 12px; padding-top: 10px; }
        .advisory-card summary { color: var(--accent-blue); cursor: pointer; font-size: 12px; font-weight: 700; }
        [data-audience-field][hidden] { display: none; }
        @media (max-width: 720px) { .form-grid { grid-template-columns: 1fr; } .form-group.full { grid-column: auto; } }
    </style>

    <div class="advisories-page">
        @if (session('success'))
            <div class="message message-success">{{ __(session('success')) }}</div>
        @endif
        @if ($errors->any())
            <div class="message message-error">
                <strong>{{ __('Please review the form:') }}</strong>
                <ul style="margin:6px 0 0;padding-left:20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <h1>{{ __('Advisory Management') }}</h1>
            <p>{{ __('Create and manage citizen-facing safety advisories. Choose the community audience that should receive each message.') }}</p>
        </section>

        <section class="panel">
            <h2>{{ __('Create advisory') }}</h2>
            <form method="POST" action="{{ route('admin.advisories.store') }}" class="advisory-form">
                @csrf
                <input type="hidden" name="form_advisory_id" value="">
                @include('dashboard.admin.partials.advisory-fields', [
                    'advisory' => null,
                    'barangays' => $barangays,
                ])
                <div class="form-actions">
                    <button class="button button-muted" name="publish_action" value="draft" type="submit">{{ __('Save draft') }}</button>
                    <button class="button button-primary" name="publish_action" value="publish" type="submit">{{ __('Publish advisory') }}</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <h2>{{ __('Draft advisories') }}</h2>
            <div class="advisory-list">
                @forelse ($draftAdvisories as $advisory)
                    @include('dashboard.admin.partials.advisory-card', [
                        'advisory' => $advisory,
                        'barangays' => $barangays,
                        'canManage' => true,
                        'isArchived' => false,
                    ])
                @empty
                    <div class="empty-state">{{ __('No draft advisories.') }}</div>
                @endforelse
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('Published advisories') }}</h2>
            <div class="advisory-list">
                @forelse ($publishedAdvisories as $advisory)
                    @include('dashboard.admin.partials.advisory-card', [
                        'advisory' => $advisory,
                        'barangays' => $barangays,
                        'canManage' => true,
                        'isArchived' => false,
                    ])
                @empty
                    <div class="empty-state">{{ __('No advisories have been published.') }}</div>
                @endforelse
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('Archived advisories') }}</h2>
            <div class="advisory-list">
                @forelse ($archivedAdvisories as $advisory)
                    @include('dashboard.admin.partials.advisory-card', [
                        'advisory' => $advisory,
                        'barangays' => $barangays,
                        'canManage' => false,
                        'isArchived' => true,
                    ])
                @empty
                    <div class="empty-state">{{ __('No archived advisories.') }}</div>
                @endforelse
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('.advisory-form').forEach(function (form) {
            const audience = form.querySelector('[name="audience_type"]');
            const sourceLanguage = form.querySelector('[name="source_language"]');
            const originalTitle = form.querySelector('[name="title_original"]');
            const originalMessage = form.querySelector('[name="body_original"]');
            const reviewed = form.querySelector('[name="translation_reviewed"]');
            const status = form.querySelector('.translation-status');
            let translationTimer;

            const updateAudienceFields = function () {
                form.querySelectorAll('[data-audience-field]').forEach(function (field) {
                    field.hidden = !field.dataset.audienceField.split(',').includes(audience.value);
                });
            };

            const requestTranslation = function () {
                window.clearTimeout(translationTimer);
                translationTimer = window.setTimeout(function () {
                    if (!originalTitle.value.trim() || !originalMessage.value.trim()) {
                        return;
                    }

                    status.textContent = {{ Js::from(__('Translating...')) }};
                    fetch({{ Js::from(route('admin.advisories.translate')) }}, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': {{ Js::from(csrf_token()) }},
                        },
                        body: JSON.stringify({
                            source_language: sourceLanguage.value,
                            title_original: originalTitle.value,
                            body_original: originalMessage.value,
                        }),
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                return response.json().then(function (payload) {
                                    throw new Error(payload.message || {{ Js::from(__('Translation is temporarily unavailable.')) }});
                                });
                            }
                            return response.json();
                        })
                        .then(function (payload) {
                            if (payload.status !== 'complete') {
                                throw new Error(payload.message || {{ Js::from(__('Translation is temporarily unavailable.')) }});
                            }
                            form.querySelector('[name="title_en"]').value = payload.title_en;
                            form.querySelector('[name="body_en"]').value = payload.body_en;
                            form.querySelector('[name="title_fil"]').value = payload.title_fil;
                            form.querySelector('[name="body_fil"]').value = payload.body_fil;
                            reviewed.value = '0';
                            status.textContent = {{ Js::from(__('Translation updated. You may review or correct it before publishing.')) }};
                        })
                        .catch(function (error) {
                            status.textContent = error.message;
                        });
                }, 500);
            };

            audience.addEventListener('change', updateAudienceFields);
            sourceLanguage.addEventListener('change', function () {
                reviewed.value = '0';
                requestTranslation();
            });
            originalTitle.addEventListener('input', function () {
                reviewed.value = '0';
                requestTranslation();
            });
            originalMessage.addEventListener('input', function () {
                reviewed.value = '0';
                requestTranslation();
            });
            form.querySelectorAll('.advisory-translation').forEach(function (field) {
                field.addEventListener('input', function () {
                    reviewed.value = '1';
                    status.textContent = {{ Js::from(__('Manual translation review saved.')) }};
                });
            });
            updateAudienceFields();
            if (originalTitle.value.trim() && originalMessage.value.trim()) {
                requestTranslation();
            }
        });
    </script>
@endsection
