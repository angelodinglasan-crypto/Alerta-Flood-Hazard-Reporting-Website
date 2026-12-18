@extends('layouts.app')

@section('page-title', __('Team Leader Dashboard'))

@section('content')
    <style>
        .leader-dashboard { display: grid; gap: 18px; }
        .leader-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .leader-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .leader-heading p { color: var(--text-muted); font-size: 14px; }
        .leader-actions { display: flex; flex-wrap: wrap; gap: 9px; }
        .leader-link { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 9px 13px; border: 1px solid var(--border-color); border-radius: 7px; color: var(--primary-blue); background: white; font-size: 13px; font-weight: 700; text-decoration: none; }
        .leader-link.primary { border-color: var(--accent-blue); color: white; background: var(--accent-blue); }
        .leader-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .leader-stat { padding: 17px; border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 8px; background: white; }
        .leader-stat span { display: block; color: var(--text-muted); font-size: 11px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
        .leader-stat strong { display: block; margin-top: 7px; color: var(--primary-blue); font-size: 28px; }
        .leader-panel { padding: 18px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
        .leader-panel-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 10px; }
        .leader-panel-heading h2 { color: var(--primary-blue); font-size: 17px; }
        .leader-assignment { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px 16px; padding: 13px 0; border-top: 1px solid var(--border-color); }
        .leader-assignment h3 { color: var(--primary-blue); font-size: 14px; }
        .leader-assignment p, .leader-meta { color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .leader-meta { text-align: right; }
        .leader-severity { display: inline-block; margin-top: 5px; padding: 4px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; }
        .leader-empty { padding: 16px 0; color: var(--text-muted); font-size: 13px; }

        @media (max-width: 760px) {
            .leader-heading { flex-direction: column; }
            .leader-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .leader-assignment { grid-template-columns: minmax(0, 1fr); }
            .leader-meta { text-align: left; }
        }

        @media (max-width: 480px) {
            .leader-actions { width: 100%; }
            .leader-link { flex: 1; }
            .leader-stat { padding: 13px; }
            .leader-panel { padding: 14px; }
        }
    </style>

    <main class="leader-dashboard">
        <header class="leader-heading">
            <div>
                <h1>{{ __('Team Leader Dashboard') }}</h1>
                <p>{{ __('An overview of active deployments for your response teams, prioritized by severity.') }}</p>
            </div>
            <nav class="leader-actions" aria-label="{{ __('Team leader actions') }}">
                <a class="leader-link primary" href="{{ route('teamleader.assigned-incidents') }}">{{ __('Assigned Incidents') }}</a>
                <a class="leader-link" href="{{ route('teamleader.operational-map') }}">{{ __('Operational Map') }}</a>
            </nav>
        </header>

        <section class="leader-stats" aria-label="{{ __('Assignment summary') }}">
            <article class="leader-stat">
                <span>{{ __('Active assignments') }}</span>
                <strong>{{ $activeCount }}</strong>
            </article>
            <article class="leader-stat" style="border-left-color:#DC2626;">
                <span>{{ __('High / critical') }}</span>
                <strong>{{ $highCount }}</strong>
            </article>
            <article class="leader-stat" style="border-left-color:#F59E0B;">
                <span>{{ __('Moderate priority') }}</span>
                <strong>{{ $moderateCount }}</strong>
            </article>
            <article class="leader-stat" style="border-left-color:#10B981;">
                <span>{{ __('Low priority') }}</span>
                <strong>{{ $lowCount }}</strong>
            </article>
        </section>

        <section class="leader-panel" aria-labelledby="dashboard-operational-map-title">
            <div class="leader-panel-heading">
                <h2 id="dashboard-operational-map-title">{{ __('Operational Map') }}</h2>
                <a class="leader-link" href="{{ route('teamleader.operational-map') }}">{{ __('Open full map') }}</a>
            </div>
            @include('dashboard.teamleader.partials.operational-map')
        </section>

        <section class="leader-panel" aria-labelledby="priority-assignments-title">
            <div class="leader-panel-heading">
                <h2 id="priority-assignments-title">{{ __('Assignments by severity') }}</h2>
                <a class="leader-link" href="{{ route('teamleader.assigned-incidents') }}">{{ __('View all') }}</a>
            </div>
            @forelse ($assignedIncidents->take(5) as $incident)
                <article class="leader-assignment">
                    <div>
                        <h3>AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} · {{ __($incident->hazard_name ?? 'Reported incident') }}</h3>
                        <p>{{ Str::limit($incident->description, 130) }}</p>
                        <span class="leader-severity" style="background:{{ $incident->severity_color ?? '#64748B' }}20;color:{{ $incident->severity_color ?? '#64748B' }};">
                            {{ __($incident->severity_name ?? 'Unknown severity') }}
                        </span>
                    </div>
                    <div class="leader-meta">
                        <strong>{{ $incident->team_name }}</strong><br>
                        {{ $incident->landmark ?: __('Location not provided') }}<br>
                        {{ __('Assigned') }} {{ \Carbon\Carbon::parse($incident->assigned_at)->diffForHumans() }}
                    </div>
                </article>
            @empty
                <p class="leader-empty">{{ __('No active assignments for your response teams.') }}</p>
            @endforelse
        </section>
    </main>
@endsection
