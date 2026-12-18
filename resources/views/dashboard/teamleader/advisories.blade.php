@extends('layouts.app')

@section('page-title', __('Advisories'))

@section('content')
    <style>
        .advisories-page { display: grid; gap: 16px; }
        .panel { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; }
        .panel h1, .panel h2 { color: var(--primary-blue); margin-bottom: 10px; }
        .panel h1 { font-size: 22px; }
        .panel h2 { font-size: 16px; }
        .panel p, .empty-state, .notice-meta { color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .notice { border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 7px; margin-top: 12px; padding: 13px; }
        .notice-title { color: var(--primary-blue); font-size: 13px; font-weight: 700; }
        .notice-body { color: var(--text-dark); font-size: 13px; line-height: 1.5; margin-top: 5px; overflow-wrap: anywhere; }
        .notice-meta { margin-top: 7px; }
    </style>

    <div class="advisories-page">
        <section class="panel">
            <h1>{{ __('Advisories') }}</h1>
            <p>{{ __('Official safety advisories and incident updates for your response teams.') }}</p>
        </section>

        <section class="panel">
            <h2>{{ __('Assigned incidents') }}</h2>
            @forelse ($assignedIncidents as $incident)
                <article class="notice">
                    <div class="notice-title">{{ __('Your team was selected for') }} AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</div>
                    <div class="notice-body">{{ __($incident->hazard_name ?? 'Reported hazard') }} · {{ $incident->description }}</div>
                    <div class="notice-body"><strong>{{ __('Nearest landmark') }}:</strong> {{ $incident->landmark ?: __('Not provided') }}</div>
                    <div class="notice-meta">{{ $incident->team_name }} · {{ __('Assigned') }} {{ \Carbon\Carbon::parse($incident->assigned_at)->diffForHumans() }}</div>
                </article>
            @empty
                <div class="empty-state">{{ __('No active team assignments. If you expect notices here, ask an administrator to link your account to its responder team.') }}</div>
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

        <section class="panel">
            <h2>{{ __('Resolved team reports') }}</h2>
            @forelse ($resolvedIncidents as $incident)
                <article class="notice" style="border-left-color:#10B981;">
                    <div class="notice-title">AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} {{ __('resolved') }}</div>
                    <div class="notice-body">{{ $incident->description }}</div>
                    <div class="notice-meta">{{ $incident->landmark ?: __('Landmark not provided') }} · {{ \Carbon\Carbon::parse($incident->updated_at)->diffForHumans() }}</div>
                </article>
            @empty
                <div class="empty-state">{{ __('No resolved reports for your linked teams.') }}</div>
            @endforelse
        </section>
    </div>
@endsection
