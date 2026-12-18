@extends('layouts.app')

@section('page-title', __('Responder Advisories'))

@section('content')
    <style>
        .advisory-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 20px; }
        .panel { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; }
        .panel h1, .panel h2 { color: var(--primary-blue); margin-bottom: 12px; }
        .panel h1 { font-size: 22px; }
        .panel h2 { font-size: 16px; }
        .panel > p { color: var(--text-muted); font-size: 13px; margin-bottom: 14px; }
        .notice { border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 7px; padding: 13px; margin-top: 10px; }
        .notice-title { color: var(--primary-blue); font-size: 13px; font-weight: 700; }
        .notice-body { color: var(--text-dark); font-size: 13px; line-height: 1.5; margin-top: 5px; }
        .notice-meta { color: var(--text-muted); font-size: 11px; margin-top: 7px; }
        .empty-state { color: var(--text-muted); font-size: 13px; padding: 14px 0; }
        @media (max-width: 760px) { .advisory-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="advisory-grid">
        <section class="panel">
            <h1>{{ __('Assignment notices') }}</h1>
            <p>{{ __('These hazards were assigned to the responder teams linked to your account.') }}</p>
            @forelse ($assignedIncidents as $incident)
                <article class="notice">
                    <div class="notice-title">{{ __('You and your team were selected for') }} AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</div>
                    <div class="notice-body">{{ __($incident->hazard_name ?? 'Reported hazard') }} · {{ $incident->description }}</div>
                    <div class="notice-body"><strong>{{ __('Nearest landmark') }}:</strong> {{ $incident->landmark ?: __('Not provided') }}</div>
                    <div class="notice-meta">{{ $incident->team_name }} · {{ __('Assigned') }} {{ \Carbon\Carbon::parse($incident->assigned_at)->diffForHumans() }}</div>
                </article>
            @empty
                <div class="empty-state">{{ __('No active assignments for your linked teams.') }}</div>
            @endforelse
        </section>

        <section class="panel">
            <h2>{{ __('Official advisories') }}</h2>
            @forelse ($activeAdvisories as $advisory)
                <article class="notice" style="border-left-color:{{ $advisory->type === 'all_clear' ? '#10B981' : '#1D4ED8' }};">
                    <div class="notice-title">{{ app()->isLocale('fil') ? ($advisory->title_fil ?: $advisory->title_en) : $advisory->title_en }}</div>
                    <div class="notice-body">{{ app()->isLocale('fil') ? ($advisory->body_fil ?: $advisory->body_en) : $advisory->body_en }}</div>
                    <div class="notice-meta">{{ __(ucwords(str_replace('_', ' ', $advisory->type))) }} · {{ \Carbon\Carbon::parse($advisory->sent_at)->diffForHumans() }}</div>
                </article>
            @empty
                <div class="empty-state">{{ __('No current advisories.') }}</div>
            @endforelse
        </section>
    </div>
@endsection
