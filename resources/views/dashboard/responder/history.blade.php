@extends('layouts.app')

@section('page-title', __('Total Incident Months'))

@section('content')
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); }
        .stat-title { font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px; letter-spacing: 0.5px; }
        .stat-value { font-size: 28px; font-weight: 800; color: var(--primary-blue); margin-bottom: 4px; }
        .stat-desc { font-size: 11px; color: var(--text-muted); }
        .history-heading { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 24px; }
        .history-heading h1 { font-size: 24px; font-weight: 800; color: var(--primary-blue); margin-bottom: 4px; }
        .history-heading p { font-size: 13px; color: var(--text-muted); }
        
        .history-export-row { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .btn-export { background: white; border: 1px solid var(--border-color); color: var(--primary-blue); padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 40px; }
        .btn-export:hover { background: #F9FAFB; }

        .filters-bar { background: white; padding: 16px; border-radius: 8px 8px 0 0; border: 1px solid var(--border-color); border-bottom: none; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .filter-btn { padding: 8px 16px; border-radius: 6px; border: 1px solid var(--border-color); background: white; color: var(--text-muted); font-size: 12px; font-weight: 600; cursor: pointer; }
        .filter-btn.active { background: var(--accent-blue); color: white; border-color: var(--accent-blue); }
        .search-input { padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 12px; width: 200px; }

        .history-table { width: 100%; border-collapse: collapse; background: white; border: 1px solid var(--border-color); border-radius: 0 0 8px 8px; overflow: hidden; }
        .history-table th { background: #F9FAFB; padding: 16px; text-align: left; font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; border-bottom: 1px solid var(--border-color); letter-spacing: 0.5px; }
        .history-table td { padding: 16px; font-size: 13px; border-bottom: 1px solid var(--border-color); vertical-align: top; }
        .history-table tr:last-child td { border-bottom: none; }

        .badge-team { background: #E0E7FF; color: #3730A3; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; display: inline-block; margin-bottom: 4px; }
        .badge-severity { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; display: inline-block; }
        
        .btn-view { border: 1px solid var(--border-color); background: white; color: var(--primary-blue); padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-view:hover { background: #F3F4F6; }

        @media (max-width: 700px) {
            .history-heading { align-items: flex-start; flex-direction: column; margin-bottom: 16px; }
            .history-heading h1 { font-size: 22px; }
            .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
            .stat-card { padding: 14px; }
            .stat-title { line-height: 1.4; letter-spacing: 0.3px; overflow-wrap: anywhere; }
            .stat-value { font-size: 24px; }
            .history-export-row { margin-bottom: 10px; }
            .btn-export { width: 100%; }
            .filters-bar { align-items: stretch; flex-direction: column; gap: 9px; padding: 12px; }
            .filter-btn { align-self: flex-start; }
            .search-input { width: 100%; min-height: 40px; }
            .history-table { display: block; border: 0; border-radius: 0; background: transparent; overflow: visible; }
            .history-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
            .history-table tbody { display: grid; gap: 12px; }
            .history-table tbody tr { display: block; padding: 6px 12px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
            .history-table td { display: grid; grid-template-columns: minmax(105px, .7fr) minmax(0, 1.3fr); gap: 8px; padding: 10px 0; border-bottom: 1px solid #F3F4F6; font-size: 12px; overflow-wrap: anywhere; }
            .history-table td:not([colspan])::before { content: attr(data-label); color: var(--text-muted); font-size: 10px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
            .history-table td[colspan] { display: block; padding: 16px 0; border: 0; text-align: center; }
            .history-table td[colspan]::before { content: none; }
            .history-table td:last-child { border-bottom: 0; }
            .btn-view { display: inline-flex; align-items: center; justify-content: center; width: 100%; min-height: 38px; }
        }

        @media (max-width: 380px) {
            .stats-grid { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    <header class="history-heading">
        <div>
            <h1>{{ __('Total Incident Months') }}</h1>
            <p>{{ __('Complete monthly history log of flood incidents, assigned responder teams, danger levels, and response results.') }}</p>
        </div>
    </header>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-title">{{ __('Total Logged Incidents') }}</div>
            <div class="stat-value">{{ str_pad($totalLogged, 2, '0', STR_PAD_LEFT) }}</div>
            <div class="stat-desc">{{ __('All recorded dispatches') }}</div>
        </div>
        <div class="stat-card" style="border-left-color: #F59E0B;">
            <div class="stat-title">{{ __('Active / In Progress') }}</div>
            <div class="stat-value">{{ str_pad($active, 2, '0', STR_PAD_LEFT) }}</div>
            <div class="stat-desc">{{ __('Teams currently deployed') }}</div>
        </div>
        <div class="stat-card" style="border-left-color: #EF4444;">
            <div class="stat-title">{{ __('High Danger Responses') }}</div>
            <div class="stat-value">{{ str_pad($highDanger, 2, '0', STR_PAD_LEFT) }}</div>
            <div class="stat-desc">{{ __('Red-level rescue & evacuation') }}</div>
        </div>
    </div>

    <div class="history-export-row">
        <a href="{{ route('responder.history.export') }}" class="btn-export">
            {{ __('Export History Log') }}
        </a>
        <a href="{{ route('responder.history.export.pdf') }}" class="btn-export">
            {{ __('Export PDF') }}
        </a>
    </div>

    <div class="filters-bar">
        <button class="filter-btn active">{{ __('All Months') }} ({{ $totalLogged }})</button>
        <input type="text" class="search-input" placeholder="{{ __('Search ID, team, danger...') }}">
    </div>

    <table class="history-table">
        <thead>
            <tr>
                <th>{{ __('Incident Date / Time') }}</th>
                <th>{{ __('Responder Team') }}</th>
                <th>{{ __('Hazard & Danger Level') }}</th>
                <th>{{ __('Progress & Response Results') }}</th>
                <th>{{ __('Action') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($history as $log)
                <tr>
                    <td data-label="{{ __('Incident Date / Time') }}">
                        <strong style="color: var(--primary-blue);">{{ \Carbon\Carbon::parse($log->assigned_at)->format('M d, Y • h:i A') }}</strong>
                        <div style="color: var(--text-muted); font-size: 12px; margin-top: 4px;">
                            {{ Str::limit($log->description, 40) }}
                        </div>
                    </td>
                    <td data-label="{{ __('Responder Team') }}">
                        <span class="badge-team">{{ $log->team_name ?? __('Unassigned') }}</span>
                    </td>
                    <td data-label="{{ __('Hazard & Danger Level') }}">
                        <span class="badge-severity" style="background: {{ $log->severity_color }}20; color: {{ $log->severity_color }};">
                            ● {{ __($log->severity_name ?? 'Unknown') }}
                        </span>
                        <div style="font-size: 12px; font-weight: 600; color: var(--text-dark); margin-top: 6px;">
                            {{ __($log->hazard_name ?? 'Hazard') }}
                        </div>
                    </td>
                    <td data-label="{{ __('Progress & Response Results') }}">
                        @if($log->resolved_at)
                            <span style="color: #10B981; font-size: 12px; font-weight: 700;">✓ {{ __('Completed') }}</span>
                        @else
                            <span style="color: #3B82F6; font-size: 12px; font-weight: 700;">{{ __('In Progress') }}</span>
                        @endif
                    </td>
                    <td data-label="{{ __('Action') }}">
                        <a class="btn-view" href="{{ route('responder.history.show', $log->dispatch_id) }}">{{ __('View Log') }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        {{ __('No history records found.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:16px;">
        {{ $history->links() }}
    </div>
@endsection