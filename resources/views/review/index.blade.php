@extends('layouts.app')

@section('page-title', __('Report Management'))

@section('content')
    <style>
        .review-header { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:16px; }
        .review-header h1 { color:var(--primary-blue); font-size:24px; }
        .review-actions { display:flex; gap:8px; }
        .btn { border:1px solid var(--border-color); border-radius:6px; padding:9px 14px; background:white; color:var(--primary-blue); font-weight:700; text-decoration:none; cursor:pointer; }
        .tabs { display:flex; gap:6px; margin-bottom:14px; overflow-x:auto; }
        .tab { padding:8px 12px; border-radius:999px; border:1px solid var(--border-color); background:white; color:var(--text-dark); text-decoration:none; font-size:13px; white-space:nowrap; }
        .tab.active { background:var(--accent-blue); color:white; border-color:var(--accent-blue); }
        .count { opacity:.75; }
        .filters { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; background:white; border:1px solid var(--border-color); border-radius:8px; padding:14px; margin-bottom:14px; }
        .filter { display:flex; flex-direction:column; gap:5px; }
        .filter label { font-size:12px; font-weight:700; color:var(--text-muted); }
        .filter input,.filter select { width:100%; border:1px solid var(--border-color); border-radius:6px; padding:8px; background:white; }
        .filter-actions { display:flex; align-items:flex-end; gap:8px; }
        .table-panel { background:white; border:1px solid var(--border-color); border-radius:8px; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; min-width:980px; }
        th,td { padding:11px 12px; border-bottom:1px solid var(--border-color); text-align:left; font-size:13px; vertical-align:middle; }
        th { background:#F9FAFB; color:var(--text-muted); }
        .status { display:inline-block; border-radius:999px; padding:4px 8px; font-size:11px; font-weight:800; }
        .status.pending { background:#FEF3C7; color:#92400E; }
        .status.approved { background:#DCFCE7; color:#166534; }
        .status.rejected { background:#FEE2E2; color:#991B1B; }
        .status.archived { background:#E5E7EB; color:#374151; }
        .bulk-bar { display:flex; justify-content:flex-end; padding:10px 12px; border-bottom:1px solid var(--border-color); }
        .pagination { padding:12px; }
        @media(max-width:900px){ .filters{grid-template-columns:repeat(2,minmax(0,1fr));} .review-header{align-items:flex-start; flex-direction:column;} }
        @media(max-width:520px){ .filters{grid-template-columns:1fr;} }
    </style>

    @if(session('success'))
        <div style="background:#DEF7EC;color:#03543F;padding:14px;border-radius:6px;margin-bottom:14px;">{{ __(session('success')) }}</div>
    @endif

    <div class="review-header">
        <div>
            <h1>{{ __('Report Management') }}</h1>
            <p style="color:var(--text-muted);font-size:13px;">{{ __('Review, verify, reject, archive, and export incident reports.') }}</p>
        </div>
        <div class="review-actions">
            <a class="btn" href="{{ route('review.rejected') }}">{{ __('Rejected Reports') }}</a>
            <a class="btn" href="{{ route('review.export.pdf', request()->query()) }}">{{ __('Export to PDF') }}</a>
        </div>
    </div>

    <nav class="tabs" aria-label="{{ __('Report status filters') }}">
        @foreach(['all' => __('All'), 'pending' => __('Pending'), 'approved' => __('Approved'), 'rejected' => __('Rejected'), 'archived' => __('Archived')] as $statusKey => $statusLabel)
            <a class="tab {{ $activeStatus === $statusKey ? 'active' : '' }}" href="{{ route('review.index', array_merge(request()->except('status','page'), ['status' => $statusKey])) }}">
                {{ $statusLabel }} <span class="count">({{ $counts[$statusKey] }})</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('review.index') }}" class="filters" id="report-filters">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="filter"><label for="date-from">{{ __('Date From') }}</label><input id="date-from" type="text" name="date_from" value="{{ request('date_from') }}" placeholder="YYYY-MM-DD" inputmode="numeric" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" maxlength="10" title="{{ __('Enter the date as YYYY-MM-DD.') }}"></div>
        <div class="filter"><label for="date-to">{{ __('Date To') }}</label><input id="date-to" type="text" name="date_to" value="{{ request('date_to') }}" placeholder="YYYY-MM-DD" inputmode="numeric" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" maxlength="10" title="{{ __('Enter the date as YYYY-MM-DD.') }}"></div>
        <div class="filter"><label for="barangay">{{ __('Barangay') }}</label><input id="barangay" type="text" name="barangay" value="{{ request('barangay') }}" placeholder="{{ __('All') }}"></div>
        <div class="filter">
        </div>
        <div class="filter">
            <label for="hazard">{{ __('Hazard Type') }}</label>
            <select id="hazard" name="hazard_type_id"><option value="">{{ __('All') }}</option>@foreach($hazardTypes as $hazard)<option value="{{ $hazard->id }}" @selected((string) request('hazard_type_id') === (string) $hazard->id)>{{ $hazard->name_en }}</option>@endforeach</select>
        </div>
        <div class="filter">
            <label for="submitted-severity">{{ __('Submitted Severity') }}</label>
            <select id="submitted-severity" name="submitted_severity_id"><option value="">{{ __('All') }}</option>@foreach($severities as $severity)<option value="{{ $severity->id }}" @selected((string) request('submitted_severity_id') === (string) $severity->id)>{{ $severity->name_en }}</option>@endforeach</select>
        </div>
        <div class="filter">
            <label for="danger-level">{{ __('Danger Level') }}</label>
            <select id="danger-level" name="danger_level_id"><option value="all">{{ __('All') }}</option>@foreach($severities as $severity)<option value="{{ $severity->id }}" @selected((string) request('danger_level_id') === (string) $severity->id)>{{ $severity->name_en }}</option>@endforeach</select>
        </div>
        <div class="filter">
            <label for="team">{{ __('Assigned Team') }}</label>
            <select id="team" name="team_id"><option value="">{{ __('All') }}</option>@foreach($teams as $team)<option value="{{ $team->id }}" @selected((string) request('team_id') === (string) $team->id)>{{ $team->name }}</option>@endforeach</select>
        </div>
        <div class="filter-actions">
            <button class="btn" type="submit">{{ __('Apply Filters') }}</button>
            <a class="btn" href="{{ route('review.index', ['status' => $activeStatus]) }}">{{ __('Clear') }}</a>
        </div>
    </form>

    <form method="POST" action="{{ route('review.archive') }}" id="archive-form">
        @csrf
        <div class="table-panel">
            <div class="bulk-bar">
                <button class="btn" type="submit" data-site-confirm="{{ __('Archive the selected reports? Records will be preserved.') }}" data-site-confirm-title="{{ __('Archive reports') }}" data-site-confirm-button="{{ __('Archive') }}">{{ __('Archive Selected') }}</button>
            </div>
            <table>
                <thead><tr><th><input type="checkbox" id="select-all" aria-label="{{ __('Select all reports') }}"></th><th>{{ __('Report') }}</th><th>{{ __('Hazard') }}</th><th>{{ __('Location') }}</th><th>{{ __('Submitted') }}</th><th>{{ __('Danger') }}</th><th>{{ __('Status') }}</th><th>{{ __('Action') }}</th></tr></thead>
                <tbody>
                    @forelse($reports as $report)
                        @php
                            $statusClass = $report->trashed() ? 'archived' : ($report->publish_state === 'published' ? 'approved' : ($report->publish_state === 'hidden' ? 'rejected' : 'pending'));
                        @endphp
                        <tr>
                            <td><input type="checkbox" name="report_ids[]" value="{{ $report->id }}" class="report-checkbox"></td>
                            <td><strong>AL-{{ str_pad($report->id, 4, '0', STR_PAD_LEFT) }}</strong><br><span style="color:var(--text-muted);">{{ \Illuminate\Support\Str::limit($report->description, 55) }}</span></td>
                            <td>{{ $report->hazardType?->name_en ?? __('Unknown') }}</td>
                            <td>{{ $report->landmark ?: __('N/A') }}</td>
                            <td>{{ $report->reported_at?->format('M d, Y h:i A') }}</td>
                            <td>{{ $report->dangerLevel?->name_en ?? __('N/A') }}</td>
                            <td><span class="status {{ $statusClass }}">{{ __(ucfirst($statusClass)) }}</span></td>
                            <td><a class="btn" href="{{ route('review.show', $report->id) }}" style="padding:6px 10px;">{{ __('View') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;padding:36px;color:var(--text-muted);">{{ __('No reports match these filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="pagination">{{ $reports->links() }}</div>
        </div>
    </form>

    <script>
        document.getElementById('select-all')?.addEventListener('change', function () {
            document.querySelectorAll('.report-checkbox').forEach(function (checkbox) { checkbox.checked = this.checked; }.bind(this));
        });
        document.querySelectorAll('#report-filters select').forEach(function (control) {
            control.addEventListener('change', function () { document.getElementById('report-filters').submit(); });
        });
    </script>
@endsection
