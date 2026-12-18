@extends('layouts.app')

@section('page-title', __('Report Details'))

@section('content')
    <style>
        .incident-detail { background: white; border: 1px solid var(--border-color); border-radius: 8px; margin: 0 auto; max-width: 800px; padding: 24px; }
        .incident-detail h1 { color: var(--primary-blue); font-size: 22px; margin-bottom: 14px; }
        .detail-grid { display: grid; gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .detail-item { border: 1px solid var(--border-color); border-radius: 7px; padding: 12px; }
        .detail-label { color: var(--text-muted); display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px; }
        .detail-value { font-size: 14px; line-height: 1.5; }
        .field-report { border-top: 1px solid var(--border-color); margin-top: 16px; padding-top: 16px; }
        .incident-detail-actions { border-top: 1px solid var(--border-color); display: flex; margin-top: 20px; padding-top: 16px; }
        .incident-back-link {
            align-items: center;
            background: var(--primary-blue);
            border: 1px solid transparent;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(11, 37, 69, 0.16);
            color: white;
            display: inline-flex;
            font-size: 14px;
            font-weight: 700;
            gap: 9px;
            min-height: 44px;
            padding: 10px 16px;
            text-decoration: none;
            transition: background-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
        }
        .incident-back-link:hover { background: var(--accent-blue); box-shadow: 0 4px 10px rgba(11, 37, 69, 0.2); transform: translateY(-1px); }
        .incident-back-link:focus-visible { outline: 3px solid rgba(29, 78, 216, 0.35); outline-offset: 3px; }
        .incident-back-link svg { height: 17px; width: 17px; }
        @media (max-width: 720px) {
            .detail-grid { grid-template-columns: 1fr; }
            .incident-detail-actions .incident-back-link { justify-content: center; width: 100%; }
        }
    </style>

    <section class="incident-detail">
        <h1>{{ __('Report') }} AL-{{ str_pad((string) $incidentReport->id, 4, '0', STR_PAD_LEFT) }}</h1>

        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">{{ __('Status') }}</span>
                <span class="detail-value">{{ app()->isLocale('fil') ? ($status->name_fil ?? $status->name_en ?? __('N/A')) : ($status->name_en ?? __('N/A')) }}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">{{ __('Hazard type') }}</span>
                <span class="detail-value">{{ app()->isLocale('fil') ? ($incidentReport->hazardType?->name_fil ?? $incidentReport->hazardType?->name_en) : ($incidentReport->hazardType?->name_en ?? __('N/A')) }}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">{{ __('Danger level') }}</span>
                <span class="detail-value">{{ app()->isLocale('fil') ? ($incidentReport->dangerLevel?->name_fil ?? $incidentReport->dangerLevel?->name_en) : ($incidentReport->dangerLevel?->name_en ?? __('N/A')) }}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">{{ __('Submitted') }}</span>
                <span class="detail-value">{{ $incidentReport->reported_at?->format('M d, Y h:i A') ?? __('N/A') }}</span>
            </div>
        </div>

        <div class="detail-item" style="margin-top:12px;">
            <span class="detail-label">{{ __('Report description') }}</span>
            <div class="detail-value">{{ $incidentReport->description }}</div>
        </div>
        <div class="detail-item" style="margin-top:12px;">
            <span class="detail-label">{{ __('Nearest landmark') }}</span>
            <div class="detail-value">{{ $incidentReport->landmark ?: __('Not provided') }}</div>
        </div>

        @forelse ($fieldReports as $fieldReport)
            <section class="field-report">
                <h2 style="color:var(--primary-blue);font-size:16px;">{{ __('Responder field update') }}</h2>
                <div class="detail-grid" style="margin-top:10px;">
                    <div class="detail-item">
                        <span class="detail-label">{{ __('Operation status') }}</span>
                        <span class="detail-value">{{ __(ucfirst($fieldReport->operation_status)) }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">{{ __('Affected individuals') }}</span>
                        <span class="detail-value">{{ $fieldReport->affected_individuals }}</span>
                    </div>
                </div>
                <div class="detail-item" style="margin-top:12px;">
                    <span class="detail-label">{{ __('Observed conditions') }}</span>
                    <div class="detail-value">{{ $fieldReport->actual_conditions }}</div>
                </div>
            </section>
        @empty
            <p class="notification-meta" style="margin-top:16px;">{{ __('No responder field updates have been submitted yet.') }}</p>
        @endforelse

        <div class="incident-detail-actions">
            <a class="incident-back-link" href="{{ route('citizen.dashboard') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5"></path>
                    <path d="m12 19-7-7 7-7"></path>
                </svg>
                <span>{{ __('Back to dashboard') }}</span>
            </a>
        </div>
    </section>
@endsection
