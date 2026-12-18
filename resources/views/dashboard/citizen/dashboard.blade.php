@extends('layouts.app')

@section('page-title', __('My Dashboard'))

@section('content')
    <style>
        /* Mobile-First Dashboard Styles */
        .hero-banner { background: var(--primary-blue); color: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
        .hero-banner h1 { font-size: 20px; margin-bottom: 8px; font-weight: 700; line-height: 1.3; }
        .hero-banner p { font-size: 13px; color: #93C5FD; margin-bottom: 16px; }
        
        .btn-report { background: var(--accent-blue); color: white; font-weight: 700; width: 100%; padding: 12px; border-radius: 8px; border: none; cursor: pointer; text-align: center; display: block; text-decoration: none; }

        /* Quick Actions */
        .quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
        .qa-card { background: white; padding: 16px; border-radius: 12px; border: 1px solid var(--border-color); text-align: center; text-decoration: none; color: var(--text-dark); }
        .qa-card.primary { background: var(--accent-blue); color: white; border: none; }
        .qa-card h3 { font-size: 14px; margin-bottom: 4px; }
        .qa-card p { font-size: 11px; opacity: 0.8; }

        /* Current Situation Cards */
        .section-title { font-size: 15px; font-weight: 700; margin-bottom: 12px; color: var(--primary-blue); }
        .kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 24px; }
        .kpi-card { background: white; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); }
        .kpi-card.amber { border-left-color: #F59E0B; }
        .kpi-card.green { border-left-color: #10B981; }
        .kpi-label { font-size: 10px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; }
        .kpi-value { font-size: 24px; font-weight: 800; color: var(--primary-blue); margin-top: 4px; }

        /* Recent Reports List */
        .report-list { background: white; border-radius: 12px; border: 1px solid var(--border-color); overflow: hidden; margin-bottom: 24px; }
        .report-item { padding: 16px; border-bottom: 1px solid var(--border-color); }
        .report-item:last-child { border-bottom: none; }
        .report-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .report-id { font-size: 12px; font-weight: 700; color: var(--accent-blue); }
        .badge { padding: 3px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; }
        .badge-high { background: #FEE2E2; color: #B91C1C; }
        .badge-mod { background: #FEF3C7; color: #B45309; }
        .badge-low { background: #DCFCE7; color: #15803D; }
        
        .report-loc { font-size: 13px; font-weight: 700; color: var(--text-dark); }
        .report-desc { font-size: 12px; color: var(--text-muted); margin-top: 4px; }

        /* Mobile Adjustments */
        @media (max-width: 600px) {
            .quick-actions { grid-template-columns: 1fr; }
            .kpi-grid { gap: 8px; }
            .kpi-value { font-size: 20px; }
        }
    </style>

    <!-- Hero Banner -->
    <div class="hero-banner">
        <h1>{{ __('Know the risk. Report the hazard. Keep our community safe.') }}</h1>
        <p>{{ __('Live verified flood updates for Barangay Bucayao, Calapan City.') }}</p>
        
        <a href="{{ route('report.create') }}" class="btn-report">{{ __('+ Report a Flood Hazard') }}</a>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="{{ route('report.create') }}" class="qa-card primary">
            <h3>{{ __('Report an Incident') }}</h3>
            <p>{{ __('Submit a new flood report') }}</p>
        </a>
        <a href="{{ route('map') }}" class="qa-card">
            <h3>{{ __('Live Hazard Map') }}</h3>
            <p>{{ __('See verified hazards') }}</p>
        </a>
    </div>

    <!-- Current Situation -->
    <h2 class="section-title">{{ __('Current Situation') }}</h2>
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">{{ __('Active') }}</div>
            <div class="kpi-value">{{ str_pad($activeIncidents, 2, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="kpi-card amber">
            <div class="kpi-label">{{ __('Review') }}</div>
            <div class="kpi-value">{{ str_pad($underReview, 2, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-label">{{ __('Resolved') }}</div>
            <div class="kpi-value">{{ str_pad($resolvedToday, 2, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    <!-- Recent Community Reports -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h2 class="section-title" style="margin: 0;">{{ __('Recent Community Reports') }}</h2>
        <a href="{{ route('map') }}" style="font-size: 12px; color: var(--accent-blue); text-decoration: none; font-weight: 600;">{{ __('View Map') }} →</a>
    </div>

    <div class="report-list">
        @forelse($recentReports as $report)
            @php
                // Determine severity badge based on severity_id
                $badgeClass = 'badge-low';
                $badgeText = __('Green • Low Danger');
                if ($report->severity_id == 2) {
                    $badgeClass = 'badge-mod';
                    $badgeText = __('Yellow • Moderate');
                } elseif ($report->severity_id == 3) {
                    $badgeClass = 'badge-high';
                    $badgeText = __('Red • High Danger');
                }
            @endphp
            <div class="report-item">
                <div class="report-header">
                    <span class="report-id">AL-{{ str_pad($report->id, 4, '0', STR_PAD_LEFT) }}</span>
                    <span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
                </div>
                <div class="report-loc">{{ Str::limit($report->description, 40) }}</div>
                <div class="report-desc">
                    {{ __('Reported') }}: {{ \Carbon\Carbon::parse($report->created_at)->diffForHumans() }}
                </div>
            </div>
        @empty
            <div class="report-item" style="text-align: center; color: gray;">
                {{ __('No recent reports found.') }}
            </div>
        @endforelse
    </div>
@endsection