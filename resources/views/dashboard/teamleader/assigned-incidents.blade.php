@extends('layouts.app')

@section('page-title', __('Assigned Incidents'))

@section('content')
    <style>
        .leader-assignments-page { display: grid; gap: 16px; }
        .leader-assignments-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .leader-assignments-heading p { color: var(--text-muted); font-size: 14px; }
        .leader-assignments-list { display: grid; gap: 12px; }
        .leader-assignment-card { padding: 16px; border: 1px solid var(--border-color); border-left: 5px solid var(--accent-blue); border-radius: 8px; background: white; }
        .leader-assignment-card header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
        .leader-assignment-card h2 { color: var(--primary-blue); font-size: 15px; }
        .leader-assignment-card p { margin-top: 8px; color: var(--text-muted); font-size: 13px; line-height: 1.5; }
        .leader-assignment-status { color: var(--text-muted); font-size: 11px; font-weight: 700; text-align: right; }
        .leader-assignment-details { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-top: 12px; color: var(--text-muted); font-size: 12px; }
        .leader-severity { display: inline-block; margin-top: 8px; padding: 4px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; }
        .leader-empty { padding: 28px; border: 1px solid var(--border-color); border-radius: 8px; background: white; color: var(--text-muted); text-align: center; }
        @media (max-width: 560px) {
            .leader-assignment-card { padding: 13px; }
            .leader-assignment-card header { flex-direction: column; }
            .leader-assignment-status { text-align: left; }
        }
    </style>

    <main class="leader-assignments-page">
        <header class="leader-assignments-heading">
            <h1>{{ __('Assigned Incidents') }}</h1>
            <p>{{ __('Active incidents assigned to your teams, ordered from highest to lowest severity.') }}</p>
        </header>

        <section class="leader-assignments-list" aria-label="{{ __('Active team assignments') }}">
            @forelse ($assignedIncidents as $incident)
                <article class="leader-assignment-card" style="border-left-color:{{ $incident->severity_color ?? '#64748B' }};">
                    <header>
                        <div>
                            <h2>AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} · {{ __($incident->hazard_name ?? 'Reported incident') }}</h2>
                            <span class="leader-severity" style="background:{{ $incident->severity_color ?? '#64748B' }}20;color:{{ $incident->severity_color ?? '#64748B' }};">
                                {{ __($incident->severity_name ?? 'Unknown severity') }} · {{ __('Priority') }}
                            </span>
                        </div>
                        <span class="leader-assignment-status">{{ __('Awaiting responder verification') }}</span>
                    </header>
                    <p>{{ $incident->description }}</p>
                    <div class="leader-assignment-details">
                        <span><strong>{{ __('Team') }}:</strong> {{ $incident->team_name }}</span>
                        <span><strong>{{ __('Location') }}:</strong> {{ $incident->landmark ?: __('Location not provided') }}</span>
                        <span><strong>{{ __('Assigned') }}:</strong> {{ \Carbon\Carbon::parse($incident->assigned_at)->diffForHumans() }}</span>
                    </div>
                </article>
            @empty
                <p class="leader-empty">{{ __('No active assignments for your response teams.') }}</p>
            @endforelse
        </section>
    </main>
@endsection
