@extends('layouts.app')

@section('page-title', __('Action Center'))

@section('content')
    <style>
        .action-center { display: grid; gap: 20px; grid-template-columns: minmax(0, 1.5fr) minmax(250px, 1fr); }
        .panel { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; }
        .panel h1, .panel h2 { color: var(--primary-blue); margin-bottom: 12px; }
        .panel h1 { font-size: 22px; }
        .panel h2 { font-size: 17px; }
        .panel p { color: var(--text-muted); font-size: 13px; line-height: 1.5; }
        .notice { border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 6px; margin-top: 12px; padding: 12px; }
        .notice-title { color: var(--primary-blue); font-size: 14px; font-weight: 700; }
        .notice-meta { color: var(--text-muted); font-size: 11px; margin-top: 6px; }
        .form-control { border: 1px solid var(--border-color); border-radius: 6px; font: inherit; font-size: 13px; min-width: 0; padding: 9px 10px; width: 100%; }
        .primary-button { background: var(--accent-blue); border: 0; border-radius: 6px; color: white; cursor: pointer; font-weight: 700; padding: 10px 14px; }
        .success-message, .error-message { border-radius: 6px; margin-bottom: 16px; padding: 12px; }
        .success-message { background: #DEF7EC; color: #03543F; }
        .error-message { background: #FEF2F2; color: #991B1B; }
        @media (max-width: 760px) { .action-center { grid-template-columns: 1fr; } }
    </style>

    @if (session('success'))
        <div class="success-message">{{ __(session('success')) }}</div>
    @endif
    @if ($errors->any())
        <div class="error-message">
            <strong>{{ __('Please review the form:') }}</strong>
            <ul style="padding-left:20px;margin-top:6px;">
                @foreach ($errors->all() as $error)
                    <li>{{ __($error) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="action-center">
        <section class="panel">
            <h1>{{ __('Assign response teams') }}</h1>
            <p>{{ __('Assign approved, unresolved reports to available teams. Busy teams remain disabled until their assigned report is resolved with verification evidence.') }}</p>
            @forelse ($assignableIncidents as $incident)
                <article class="notice">
                    <div class="notice-title">AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} · {{ Str::limit($incident->description, 100) }}</div>
                    <div class="notice-meta">{{ __('Nearest landmark') }}: {{ $incident->landmark ?: __('Not provided') }}</div>
                    <div class="notice-meta">{{ __('Hazard') }}: {{ $incident->hazard_name ?: __('Unknown') }} · {{ __('Danger level') }}: {{ $incident->danger_level_name ?: __('Unknown') }} · {{ __('Affected') }}: {{ $incident->affected_individuals ?? 0 }}</div>
                    @if ($incident->medical_assistance_required)
                        <div class="notice-meta" style="color:#B91C1C;font-weight:800;">{{ __('Medical assistance required') }}</div>
                    @endif
                    <form method="POST" action="{{ route('admin.dispatches.assign') }}" style="display:flex;gap:8px;margin-top:10px;">
                        @csrf
                        <input type="hidden" name="report_id" value="{{ $incident->id }}">
                        <select name="team_id" class="form-control" required>
                            <option value="">{{ __('Select a response team') }}</option>
                            @foreach ($teams as $team)
                                <option value="{{ $team->id }}" @disabled($team->is_in_action)>
                                    {{ $team->name }}{{ $team->is_in_action ? ' (' . __('In action; verification needed') . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <button class="primary-button" type="submit" @disabled(!$hasAvailableTeams)>{{ __('Assign') }}</button>
                    </form>
                </article>
            @empty
                <p style="margin-top:12px;">{{ __('There are no approved reports awaiting assignment.') }}</p>
            @endforelse

            <h2 style="margin-top:22px;">{{ __('Active team assignments') }}</h2>
            @forelse ($activeDispatches as $dispatch)
                <article class="notice">
                    <div class="notice-title">{{ $dispatch->team_name }} {{ __('selected for') }} AL-{{ str_pad($dispatch->id, 4, '0', STR_PAD_LEFT) }}</div>
                    <p style="margin-top:5px;">{{ $dispatch->description }}</p>
                    <div class="notice-meta">{{ __('Nearest landmark') }}: {{ $dispatch->landmark ?: __('Not provided') }} · {{ __('Assigned') }} {{ \Carbon\Carbon::parse($dispatch->assigned_at)->diffForHumans() }}</div>
                    <div class="notice-meta">{{ __('Danger level') }}: {{ $dispatch->danger_level_name ?: __('Unknown') }}</div>
                    @if ($dispatch->medical_assistance_required)
                        <div class="notice-meta" style="color:#B91C1C;font-weight:800;">{{ __('Medical assistance required') }}</div>
                    @endif
                </article>
            @empty
                <p>{{ __('No active response teams are assigned.') }}</p>
            @endforelse
        </section>

        <aside class="panel">
            <h2>{{ __('Recently resolved reports') }}</h2>
            @forelse ($resolvedIncidents as $incident)
                <article class="notice" style="border-left-color:#10B981;">
                    <div class="notice-title">AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} {{ __('resolved') }}</div>
                    <p style="margin-top:5px;">{{ Str::limit($incident->description, 120) }}</p>
                    <div class="notice-meta">{{ __('Nearest landmark') }}: {{ $incident->landmark ?: __('Not provided') }} · {{ \Carbon\Carbon::parse($incident->updated_at)->diffForHumans() }}</div>
                </article>
            @empty
                <p>{{ __('No reports have been resolved yet.') }}</p>
            @endforelse
        </aside>
    </div>
@endsection
