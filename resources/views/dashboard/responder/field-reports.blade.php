@extends('layouts.app')

@section('page-title', __('Field Reports'))

@section('content')
    <style>
        .field-reports-page { display: grid; gap: 16px; }
        .field-reports-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
        .field-reports-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .field-reports-heading p { color: var(--text-muted); font-size: 13px; }
        .field-report-list { display: grid; gap: 12px; }
        .field-report-card { padding: 18px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
        .field-report-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color); }
        .field-report-header h2 { color: var(--primary-blue); font-size: 16px; }
        .field-report-meta { margin-top: 5px; color: var(--text-muted); font-size: 12px; }
        .field-report-status { flex: 0 0 auto; padding: 5px 9px; border-radius: 999px; background: #DBEAFE; color: #1E40AF; font-size: 11px; font-weight: 800; }
        .field-report-status.resolved { background: #D1FAE5; color: #065F46; }
        .field-report-content { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; padding-top: 14px; }
        .field-report-content h3 { margin-bottom: 5px; color: var(--text-muted); font-size: 11px; letter-spacing: .04em; text-transform: uppercase; }
        .field-report-content p { color: var(--text-dark); font-size: 13px; line-height: 1.55; overflow-wrap: anywhere; }
        .field-report-flags { display: flex; flex-wrap: wrap; gap: 8px; }
        .field-report-flag { padding: 5px 9px; border-radius: 999px; background: #F3F4F6; color: #374151; font-size: 11px; font-weight: 700; }
        .field-report-flag.medical { background: #FEE2E2; color: #991B1B; }
        .field-report-evidence { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .field-report-evidence a, .field-report-action { display: inline-flex; align-items: center; min-height: 34px; padding: 7px 10px; border: 1px solid var(--border-color); border-radius: 6px; color: var(--primary-blue); background: white; font-size: 12px; font-weight: 700; text-decoration: none; }
        .field-reports-empty { padding: 34px 20px; border: 1px dashed #CBD5E1; border-radius: 8px; background: white; text-align: center; }
        .field-reports-empty h2 { margin-bottom: 7px; color: var(--primary-blue); font-size: 17px; }
        .field-reports-empty p { margin-bottom: 14px; color: var(--text-muted); font-size: 13px; }

        @media (max-width: 600px) {
            .field-reports-heading { flex-direction: column; }
            .field-report-card { padding: 14px; }
            .field-report-header { flex-direction: column; }
            .field-report-content { grid-template-columns: minmax(0, 1fr); gap: 11px; }
        }
    </style>

    @if (session('success') || session('error'))
        <div role="status" style="background:{{ session('error') ? '#FEF2F2' : '#DEF7EC' }};color:{{ session('error') ? '#991B1B' : '#03543F' }};padding:12px;border-radius:6px;margin-bottom:16px;">
            {{ __(session('success') ?? session('error')) }}
        </div>
    @endif

    <main class="field-reports-page">
        <header class="field-reports-heading">
            <div>
                <h1>{{ __('Field Reports') }}</h1>
                <p>{{ __('Recorded observations and status updates submitted by your response teams.') }}</p>
            </div>
            <a class="field-report-action" href="{{ route('responder.assigned-incidents') }}">{{ __('Open assigned incidents') }}</a>
        </header>

        @if ($fieldReports->isEmpty())
            <section class="field-reports-empty">
                <h2>{{ __('No field reports yet') }}</h2>
                <p>{{ __('Submitted field assessments will appear here with their incident details and evidence.') }}</p>
                <a class="field-report-action" href="{{ route('responder.assigned-incidents') }}">{{ __('Go to assigned incidents') }}</a>
            </section>
        @else
            <section class="field-report-list" aria-label="{{ __('Submitted field reports') }}">
                @foreach ($fieldReports as $fieldReport)
                    <article class="field-report-card">
                        <header class="field-report-header">
                            <div>
                                <h2>AL-{{ str_pad($fieldReport->incident_report_id, 4, '0', STR_PAD_LEFT) }} · {{ __($fieldReport->confirmed_hazard_name ?? 'Reported hazard') }}</h2>
                                <p class="field-report-meta">
                                    {{ $fieldReport->team_name }} · {{ __('Submitted') }} {{ \Carbon\Carbon::parse($fieldReport->created_at)->format('M d, Y · h:i A') }}
                                </p>
                                <p class="field-report-meta">
                                    {{ __('Original report') }}: {{ Str::limit($fieldReport->incident_description, 100) }}
                                    @if ($fieldReport->landmark)
                                        · {{ $fieldReport->landmark }}
                                    @endif
                                </p>
                            </div>
                            <span class="field-report-status {{ $fieldReport->operation_status === 'resolved' ? 'resolved' : '' }}">
                                {{ __(ucfirst($fieldReport->operation_status)) }}
                            </span>
                        </header>

                        <div class="field-report-content">
                            <div>
                                <h3>{{ __('Actual conditions observed') }}</h3>
                                <p>{{ $fieldReport->actual_conditions }}</p>
                            </div>
                            <div>
                                <h3>{{ __('Assessment') }}</h3>
                                <p>{{ __('Confirmed hazard type') }}: {{ __($fieldReport->confirmed_hazard_name ?? 'Unknown') }}</p>
                                <p>{{ __('Verified severity') }}: {{ __($fieldReport->verified_severity_name ?? 'Unknown') }}</p>
                                <p>{{ __('Number of affected individuals') }}: {{ $fieldReport->affected_individuals }}</p>
                            </div>
                            <div>
                                <h3>{{ __('Other observations') }}</h3>
                                <p>{{ $fieldReport->other_observations ?: __('No additional observations.') }}</p>
                            </div>
                            <div>
                                <h3>{{ __('Response requirements') }}</h3>
                                <div class="field-report-flags">
                                    @if ($fieldReport->evacuation_required)
                                        <span class="field-report-flag">{{ __('Evacuation required') }}</span>
                                    @endif
                                    @if ($fieldReport->medical_assistance_required)
                                        <span class="field-report-flag medical">{{ __('Medical assistance required') }}</span>
                                    @endif
                                    @if (! $fieldReport->evacuation_required && ! $fieldReport->medical_assistance_required)
                                        <span class="field-report-flag">{{ __('No additional response requirement reported') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="field-report-evidence">
                            @foreach ($fieldReport->photos as $photo)
                                <a href="{{ route('responder.field-reports.photos.show', [$fieldReport->id, $photo->id]) }}" target="_blank" rel="noopener">
                                    {{ __('View evidence') }} · {{ strtoupper(pathinfo($photo->mime_type, PATHINFO_EXTENSION)) }}
                                </a>
                            @endforeach
                            <a href="{{ route('responder.history.show', $fieldReport->dispatch_id) }}">{{ __('View incident log') }}</a>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>
@endsection
