@extends('layouts.app')

@section('page-title', __('Incident History Log'))

@section('content')
    <style>
        .history-detail { display: grid; gap: 16px; }
        .history-detail-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
        .history-detail-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .history-detail-heading p { color: var(--text-muted); font-size: 13px; }
        .history-detail-back { display: inline-flex; align-items: center; min-height: 38px; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 7px; color: var(--primary-blue); background: white; font-size: 13px; font-weight: 700; text-decoration: none; }
        .history-detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .history-detail-card { min-width: 0; padding: 18px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
        .history-detail-card h2 { margin-bottom: 13px; color: var(--primary-blue); font-size: 16px; }
        .history-detail-row { display: grid; grid-template-columns: minmax(110px, .7fr) minmax(0, 1.3fr); gap: 12px; padding: 9px 0; border-top: 1px solid #EEF0F3; font-size: 13px; }
        .history-detail-row strong { color: var(--text-muted); font-size: 12px; }
        .history-detail-row span { overflow-wrap: anywhere; }
        .history-field-report { margin-top: 12px; padding: 14px; border: 1px solid var(--border-color); border-radius: 7px; }
        .history-field-report:first-of-type { margin-top: 0; }
        .history-field-report h3 { margin-bottom: 8px; color: var(--primary-blue); font-size: 14px; }
        .history-field-report p { margin-top: 7px; color: var(--text-dark); font-size: 13px; line-height: 1.55; overflow-wrap: anywhere; }
        .history-field-report .history-report-meta { color: var(--text-muted); font-size: 11px; }
        .history-evidence { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .history-evidence a { color: var(--accent-blue); font-size: 12px; font-weight: 700; }
        .history-empty { color: var(--text-muted); font-size: 13px; }

        @media (max-width: 700px) {
            .history-detail-heading { flex-direction: column; }
            .history-detail-grid { grid-template-columns: minmax(0, 1fr); }
            .history-detail-card { padding: 14px; }
            .history-detail-row { grid-template-columns: minmax(100px, .6fr) minmax(0, 1.4fr); gap: 8px; }
        }
    </style>

    <main class="history-detail">
        @php($isTeamLeader = (int) auth()->user()->role_id === 5)
        <header class="history-detail-heading">
            <div>
                <h1>{{ __('Incident History Log') }} · AL-{{ str_pad($dispatch->incident_id, 4, '0', STR_PAD_LEFT) }}</h1>
                <p>{{ __('Full assignment timeline and responder assessments for this incident.') }}</p>
            </div>
            <a class="history-detail-back" href="{{ $isTeamLeader ? route('teamleader.dashboard') : route('responder.history') }}">
                {{ $isTeamLeader ? __('Back to Dashboard') : __('Back to History') }}
            </a>
        </header>

        <div class="history-detail-grid">
            <section class="history-detail-card">
                <h2>{{ __('Incident information') }}</h2>
                <div class="history-detail-row"><strong>{{ __('Hazard') }}</strong><span>{{ __($dispatch->hazard_name ?? 'Unknown') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Danger level') }}</strong><span>{{ __($dispatch->severity_name ?? 'Unknown') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Location') }}</strong><span>{{ $dispatch->landmark ?: __('Location not provided') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Description') }}</strong><span>{{ $dispatch->description }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Reported') }}</strong><span>{{ $dispatch->reported_at ? \Carbon\Carbon::parse($dispatch->reported_at)->format('M d, Y · h:i A') : __('Not recorded') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Assigned team') }}</strong><span>{{ $dispatch->team_name }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Affected individuals') }}</strong><span>{{ $dispatch->affected_individuals ?? 0 }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Evacuation') }}</strong><span>{{ $dispatch->evacuation_required ? __('Required') : __('Not required') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Medical assistance') }}</strong><span>{{ $dispatch->medical_assistance_required ? __('Required') : __('Not required') }}</span></div>
                @if ($dispatch->dispatch_notes)
                    <div class="history-detail-row"><strong>{{ __('Assignment notes') }}</strong><span>{{ $dispatch->dispatch_notes }}</span></div>
                @endif
            </section>

            <section class="history-detail-card">
                <h2>{{ __('Operation timeline') }}</h2>
                <div class="history-detail-row"><strong>{{ __('Assigned') }}</strong><span>{{ \Carbon\Carbon::parse($dispatch->assigned_at)->format('M d, Y · h:i A') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Dispatched') }}</strong><span>{{ $dispatch->dispatched_at ? \Carbon\Carbon::parse($dispatch->dispatched_at)->format('M d, Y · h:i A') : __('Not recorded') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Arrived') }}</strong><span>{{ $dispatch->arrived_at ? \Carbon\Carbon::parse($dispatch->arrived_at)->format('M d, Y · h:i A') : __('Not recorded') }}</span></div>
                <div class="history-detail-row"><strong>{{ __('Resolved') }}</strong><span>{{ $dispatch->resolved_at ? \Carbon\Carbon::parse($dispatch->resolved_at)->format('M d, Y · h:i A') : __('Still in progress') }}</span></div>
            </section>
        </div>

        <section class="history-detail-card">
            <h2>{{ __('Responder field assessments') }}</h2>
            @forelse ($fieldReports as $fieldReport)
                <article class="history-field-report">
                    <h3>{{ __($fieldReport->operation_status === 'resolved' ? 'Resolved' : 'Ongoing') }} · {{ __($fieldReport->verified_severity_name ?? 'Unknown') }}</h3>
                    <p class="history-report-meta">
                        {{ $fieldReport->team_name }} · {{ \Carbon\Carbon::parse($fieldReport->created_at)->format('M d, Y · h:i A') }}
                    </p>
                    <p><strong>{{ __('Actual conditions observed') }}:</strong> {{ $fieldReport->actual_conditions }}</p>
                    <p><strong>{{ __('Confirmed hazard type') }}:</strong> {{ __($fieldReport->confirmed_hazard_name ?? 'Unknown') }}</p>
                    <p><strong>{{ __('Number of affected individuals') }}:</strong> {{ $fieldReport->affected_individuals }}</p>
                    @if ($fieldReport->other_observations)
                        <p><strong>{{ __('Other observations') }}:</strong> {{ $fieldReport->other_observations }}</p>
                    @endif
                    <p>
                        <strong>{{ __('Evacuation') }}:</strong> {{ $fieldReport->evacuation_required ? __('Required') : __('Not required') }}
                        · <strong>{{ __('Medical assistance') }}:</strong> {{ $fieldReport->medical_assistance_required ? __('Required') : __('Not required') }}
                    </p>
                    @if ($fieldReport->photos->isNotEmpty())
                        <div class="history-evidence">
                            @foreach ($fieldReport->photos as $photo)
                                <a href="{{ route($isTeamLeader ? 'teamleader.field-reports.photos.show' : 'responder.field-reports.photos.show', [$fieldReport->id, $photo->id]) }}" target="_blank" rel="noopener">
                                    {{ __('View evidence') }} {{ $loop->iteration }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <p class="history-empty">{{ __('No responder field assessments were submitted for this assignment.') }}</p>
            @endforelse
        </section>
    </main>
@endsection
