@php
    $audienceLabel = match ($advisory->audience_type) {
        'barangay' => __('Specific Barangay') . ': ' . $advisory->audience_barangay,
        'sitio' => __('Specific Sitio') . ': ' . $advisory->audience_sitio . ', ' . $advisory->audience_barangay,
        default => __('Everyone'),
    };
@endphp
<article class="advisory-card {{ $isArchived ? 'archived' : '' }}">
    <div class="advisory-heading">
        <div>
            <div class="advisory-title">{{ app()->isLocale('fil') ? ($advisory->title_fil ?: $advisory->title_en) : $advisory->title_en }}</div>
            <div class="advisory-meta">
                {{ $audienceLabel }} · {{ __(ucwords(str_replace('_', ' ', $advisory->type))) }}
                @if ($isArchived)
                    · {{ __('Archived') }} {{ \Carbon\Carbon::parse($advisory->archived_at)->diffForHumans() }}
                @elseif ($advisory->status === 'sent')
                    · {{ __('Published') }} {{ \Carbon\Carbon::parse($advisory->sent_at)->diffForHumans() }}
                @else
                    · {{ __('Draft') }}
                @endif
            </div>
        </div>
        @if ($canManage)
            <div class="form-actions" style="margin:0;">
                @if ($advisory->status === 'draft')
                    <form method="POST" action="{{ route('admin.advisories.publish', $advisory->id) }}">
                        @csrf
                        <button class="button button-primary" type="submit">{{ __('Publish advisory') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.advisories.archive', $advisory->id) }}">
                    @csrf
                    <button class="button button-danger" type="submit">{{ __('Archive') }}</button>
                </form>
            </div>
        @endif
    </div>

    <p style="font-size:12px;line-height:1.5;margin:9px 0 0;">
        {{ app()->isLocale('fil') ? ($advisory->body_fil ?: $advisory->body_en) : $advisory->body_en }}
    </p>

    @if ($canManage)
        <details>
            <summary>{{ __('Edit advisory') }}</summary>
            <form method="POST" action="{{ route('admin.advisories.update', $advisory->id) }}" class="advisory-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_advisory_id" value="{{ $advisory->id }}">
                @include('dashboard.admin.partials.advisory-fields', [
                    'advisory' => $advisory,
                    'barangays' => $barangays,
                ])
                <div class="form-actions">
                    <button class="button button-primary" type="submit">{{ __('Save changes') }}</button>
                </div>
            </form>
        </details>
    @endif
</article>
