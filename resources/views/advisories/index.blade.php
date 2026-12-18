@extends('layouts.app')

@section('page-title', __('Advisories'))

@section('content')
    <style>
        .advisories-page { display: grid; gap: 16px; }
        .panel, .public-advisory { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; }
        .panel h1 { color: var(--primary-blue); font-size: 23px; margin-bottom: 8px; }
        .panel p, .notice-meta { color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .public-advisory { border-left: 4px solid #1D4ED8; }
        .public-advisory.all-clear { border-left-color: #10B981; }
        .notice-title { color: var(--primary-blue); font-size: 15px; font-weight: 700; }
        .notice-body { color: var(--text-dark); font-size: 13px; line-height: 1.6; margin-top: 7px; white-space: pre-line; }
        .empty-state { color: var(--text-muted); font-size: 13px; padding: 12px 0; }
        .advisory-list { display: grid; gap: 12px; margin-top: 16px; }
    </style>

    @php($isFilipino = app()->isLocale('fil'))

    <div class="advisories-page">
        <section class="panel">
            <h1>{{ __('Advisories') }}</h1>
            <p>{{ __('Official safety information and warnings for your community.') }}</p>
        </section>

        <section class="panel">
            <div class="advisory-list">
                @forelse ($advisories as $advisory)
                    <article class="public-advisory {{ $advisory->type === 'all_clear' ? 'all-clear' : '' }}">
                        <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;">
                            <h2 class="notice-title">{{ $isFilipino ? ($advisory->title_fil ?: $advisory->title_en) : $advisory->title_en }}</h2>
                            <span class="notice-meta">{{ \Carbon\Carbon::parse($advisory->sent_at)->format('M d, Y h:i A') }}</span>
                        </div>
                        <p class="notice-body">{{ $isFilipino ? ($advisory->body_fil ?: $advisory->body_en) : $advisory->body_en }}</p>
                        <span style="display:inline-block;margin-top:10px;background:{{ $advisory->type === 'all_clear' ? '#DEF7EC' : '#E0E7FF' }};color:{{ $advisory->type === 'all_clear' ? '#03543F' : '#3730A3' }};padding:4px 8px;border-radius:4px;font-size:11px;font-weight:700;text-transform:uppercase;">
                            {{ __(ucwords(str_replace('_', ' ', $advisory->type))) }}
                        </span>
                    </article>
                @empty
                    <div class="empty-state">{{ __('No current advisories.') }}</div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
