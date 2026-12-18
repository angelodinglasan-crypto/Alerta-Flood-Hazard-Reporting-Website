@extends('layouts.app')

@section('page-title', __('Historical Analytics'))

@section('content')
    <style>
        .analytics-header { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:18px; }
        .analytics-header h1 { color:var(--primary-blue); font-size:24px; margin:0 0 4px; }
        .analytics-subtitle { color:var(--text-muted); font-size:13px; margin:0; }
        .analytics-actions { display:flex; flex-wrap:wrap; gap:8px; }
        .analytics-button { display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--border-color); border-radius:6px; padding:9px 14px; background:white; color:var(--primary-blue); font-size:13px; font-weight:700; text-decoration:none; cursor:pointer; }
        .analytics-button.primary { background:var(--accent-blue); border-color:var(--accent-blue); color:white; }
        .analytics-panel { background:white; border:1px solid var(--border-color); border-radius:8px; padding:18px; margin-bottom:18px; min-width:0; }
        .analytics-panel h2 { color:var(--primary-blue); font-size:16px; margin:0 0 14px; }
        .analytics-filters { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; align-items:end; }
        .analytics-field { display:flex; flex-direction:column; gap:5px; }
        .analytics-field label { color:var(--text-muted); font-size:12px; font-weight:700; }
        .analytics-field input,.analytics-field select { width:100%; min-height:38px; border:1px solid var(--border-color); border-radius:6px; padding:8px; background:white; }
        .analytics-field-error { color:#B91C1C; font-size:12px; }
        .analytics-stats { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
        .analytics-stat { display:block; min-width:0; padding:15px; background:white; border:1px solid var(--border-color); border-radius:8px; color:inherit; text-decoration:none; }
        .analytics-stat strong { display:block; color:var(--primary-blue); font-size:22px; line-height:1.2; }
        .analytics-stat span { display:block; margin-top:5px; color:var(--text-muted); font-size:12px; }
        .analytics-insights { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
        .analytics-insight { padding:15px; border:1px solid var(--border-color); border-radius:8px; background:#F8FAFC; }
        .analytics-insight span { display:block; color:var(--text-muted); font-size:12px; margin-bottom:6px; }
        .analytics-insight strong { display:block; color:var(--primary-blue); font-size:16px; overflow-wrap:anywhere; }
        .analytics-insight small { display:block; margin-top:5px; color:var(--text-muted); font-size:12px; }
        .analytics-charts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
        .analytics-chart { position:relative; height:300px; }
        .analytics-chart-select { margin-bottom:12px; }
        .analytics-chart-select select { width:100%; max-width:280px; min-height:38px; border:1px solid var(--border-color); border-radius:6px; padding:8px; background:white; }
        .analytics-month-filter { display:flex; align-items:center; gap:10px; margin-bottom:18px; }
        .analytics-month-filter label { color:var(--text-muted); font-size:12px; font-weight:700; }
        .analytics-month-filter select { width:100%; max-width:220px; min-height:38px; border:1px solid var(--border-color); border-radius:6px; padding:8px; background:white; }
        .analytics-month-filter-help { color:var(--text-muted); font-size:12px; }
        .analytics-sample-note { color:#92400E; background:#FFFBEB; border:1px solid #FDE68A; border-radius:6px; margin:0 0 18px; padding:10px 12px; font-size:12px; }
        .analytics-table-wrap { overflow-x:auto; }
        .analytics-table { width:100%; border-collapse:collapse; min-width:520px; }
        .analytics-table th,.analytics-table td { border-bottom:1px solid var(--border-color); padding:10px 12px; text-align:left; font-size:13px; }
        .analytics-table th { background:#F9FAFB; color:var(--text-muted); }
        .analytics-table td:last-child,.analytics-table th:last-child { text-align:right; }
        .analytics-empty { color:var(--text-muted); text-align:center; padding:22px 10px; }
        .analytics-error { color:#991B1B; background:#FEE2E2; border-radius:6px; margin-bottom:14px; padding:12px; }
        @media(max-width:1000px) {
            .analytics-stats { grid-template-columns:repeat(3,minmax(0,1fr)); }
            .analytics-filters { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
        @media(max-width:700px) {
            .analytics-header { align-items:flex-start; flex-direction:column; }
            .analytics-charts,.analytics-insights { grid-template-columns:1fr; }
            .analytics-chart { height:260px; }
            .analytics-month-filter { align-items:flex-start; flex-direction:column; }
        }
        @media(max-width:480px) {
            .analytics-stats,.analytics-filters { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
    </style>

    <div class="analytics-header">
        <div>
            <h1>{{ __('Historical Analytics') }}</h1>
            <p class="analytics-subtitle">{{ __('Incident trends, barangay impact, and response-team performance.') }}</p>
        </div>
        <div class="analytics-actions">
            <a class="analytics-button" href="{{ route('review.export.pdf', request()->only('date_from', 'date_to')) }}">{{ __('Export filtered reports to PDF') }}</a>
        </div>
    </div>

    @if($errors->any())
        <div class="analytics-error" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="analytics-panel" aria-labelledby="analytics-filter-title">
        <h2 id="analytics-filter-title">{{ __('Historical date range') }}</h2>
        <form method="GET" action="{{ route('admin.analytics') }}" class="analytics-filters">
            <div class="analytics-field">
                <label for="analytics-date-from">{{ __('Date From (YYYY-MM-DD)') }}</label>
                <input id="analytics-date-from" type="text" name="date_from" value="{{ $dateFrom }}" placeholder="YYYY-MM-DD" inputmode="numeric" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" maxlength="10">
                @error('date_from')<span class="analytics-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="analytics-field">
                <label for="analytics-date-to">{{ __('Date To (YYYY-MM-DD)') }}</label>
                <input id="analytics-date-to" type="text" name="date_to" value="{{ $dateTo }}" placeholder="YYYY-MM-DD" inputmode="numeric" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" maxlength="10">
                @error('date_to')<span class="analytics-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="analytics-actions">
                <button class="analytics-button primary" type="submit">{{ __('Apply date range') }}</button>
                <a class="analytics-button" href="{{ route('admin.analytics') }}">{{ __('Clear') }}</a>
            </div>
        </form>
    </section>

    <section class="analytics-stats" aria-label="{{ __('Incident summary') }}">
        <a class="analytics-stat" href="{{ route('review.index', array_merge(request()->only('date_from', 'date_to'), ['status' => 'all'])) }}">
            <strong>{{ $summaryStats['total'] }}</strong><span>{{ __('Total Incidents') }}</span>
        </a>
        <a class="analytics-stat" href="{{ route('review.index', array_merge(request()->only('date_from', 'date_to'), ['status' => 'pending'])) }}">
            <strong>{{ $summaryStats['pending'] }}</strong><span>{{ __('Pending Reports') }}</span>
        </a>
        <a class="analytics-stat" href="{{ route('review.index', array_merge(request()->only('date_from', 'date_to'), ['status' => 'approved'])) }}">
            <strong>{{ $summaryStats['approved'] }}</strong><span>{{ __('Approved Reports') }}</span>
        </a>
        <a class="analytics-stat" href="{{ route('review.rejected', array_merge(request()->only('date_from', 'date_to'))) }}">
            <strong>{{ $summaryStats['rejected'] }}</strong><span>{{ __('Rejected Reports') }}</span>
        </a>
        <div class="analytics-stat"><strong>{{ $summaryStats['ongoing'] }}</strong><span>{{ __('Ongoing Incidents') }}</span></div>
        <div class="analytics-stat"><strong>{{ $summaryStats['resolved'] }}</strong><span>{{ __('Resolved Incidents') }}</span></div>
    </section>

    <section class="analytics-insights" aria-label="{{ __('Historical highlights') }}">
        <div class="analytics-insight">
            <span>{{ __('Most frequently reported hazard') }}</span>
            <strong>{{ $topHazard->label ?? __('No data') }}</strong>
            @if($topHazard)<small>{{ $topHazard->total }} {{ __('Reports') }}</small>@endif
        </div>
        <div class="analytics-insight">
            <span>{{ __('Barangay with the most incidents') }}</span>
            <strong>{{ $topBarangay->label ?? __('No data') }}</strong>
            @if($topBarangay)<small>{{ $topBarangay->total }} {{ __('Incidents') }}</small>@endif
        </div>
        <div class="analytics-insight">
            <span>{{ __('Most frequently assigned responder team') }}</span>
            <strong>{{ $topTeam->name ?? __('No data') }}</strong>
            @if($topTeam)<small>{{ $topTeam->incidents }} {{ __('Incidents handled') }}</small>@endif
        </div>
    </section>

    <form method="GET" action="{{ route('admin.analytics') }}" class="analytics-month-filter">
        <input type="hidden" name="date_from" value="{{ $dateFrom }}">
        <input type="hidden" name="date_to" value="{{ $dateTo }}">
        <label for="analytics-month-filter">{{ __('Filter monthly charts by month') }}</label>
        <select id="analytics-month-filter" name="month">
            <option value="">{{ __('All Months') }}</option>
            @foreach($monthlyChartMonthOptions as $month)
                <option value="{{ $month }}" @selected($selectedMonth === $month)>{{ $month }}</option>
            @endforeach
        </select>
        <small class="analytics-month-filter-help">{{ __('Trend graphs show the available history through the selected month.') }}</small>
    </form>
    @if($showSampleHistory)
        <p class="analytics-sample-note" role="note">
            {{ __('Illustrative sample history is shown to demonstrate chart trends. It is not included in report totals.') }}
        </p>
    @endif

    <section class="analytics-charts" aria-label="{{ __('Incident visualizations') }}">
        <div class="analytics-panel">
            <h2>{{ __('Incident distribution') }}</h2>
            <div class="analytics-chart-select">
                <label for="analytics-dimension">{{ __('Group statistics by') }}</label>
                <select id="analytics-dimension">
                    @foreach($chartDimensions as $key => $dimension)
                        <option value="{{ $key }}">{{ $dimension['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="analytics-chart"><canvas id="analytics-bar-chart" role="img" aria-label="{{ __('Bar chart of incident distribution') }}"></canvas></div>
        </div>
        <div class="analytics-panel">
            <h2>{{ __('Incident distribution pie chart') }}</h2>
            <div class="analytics-chart"><canvas id="analytics-pie-chart" role="img" aria-label="{{ __('Pie chart of incident distribution') }}"></canvas></div>
        </div>
        <div class="analytics-panel">
            <h2>{{ __('Historical incident distribution') }}</h2>
            <div class="analytics-chart"><canvas id="monthly-distribution-chart" role="img" aria-label="{{ __('Line chart of monthly incidents') }}"></canvas></div>
        </div>
        <div class="analytics-panel">
            <h2>{{ __('Severity level trends') }}</h2>
            <div class="analytics-chart"><canvas id="severity-trend-chart" role="img" aria-label="{{ __('Line chart of monthly severity levels') }}"></canvas></div>
        </div>
        <div class="analytics-panel">
            <h2>{{ __('Danger level trends') }}</h2>
            <div class="analytics-chart"><canvas id="danger-trend-chart" role="img" aria-label="{{ __('Line chart of monthly danger levels') }}"></canvas></div>
        </div>
    </section>

    <section class="analytics-panel">
        <h2>{{ __('Incidents per Barangay') }}</h2>
        <div class="analytics-table-wrap">
            <table class="analytics-table">
                <thead><tr><th>{{ __('Barangay') }}</th><th>{{ __('Incidents') }}</th></tr></thead>
                <tbody>
                    @forelse($barangayStats as $barangay)
                        <tr><td>{{ $barangay->label }}</td><td>{{ $barangay->total }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="analytics-empty">{{ __('No reports in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="analytics-panel">
        <h2>{{ __('Incidents handled by responder team') }}</h2>
        <div class="analytics-table-wrap">
            <table class="analytics-table">
                <thead><tr><th>{{ __('Responder Team') }}</th><th>{{ __('Incidents handled') }}</th><th>{{ __('Resolved Incidents') }}</th></tr></thead>
                <tbody>
                    @forelse($teamPerformance as $team)
                        <tr><td>{{ $team->name }}</td><td>{{ $team->incidents }}</td><td>{{ $team->resolved }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="analytics-empty">{{ __('No team assignments in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartDimensions = @js($chartDimensions);
        const monthlyDistribution = @js($monthlyDistribution);
        const monthlyChartMonths = @js($monthlyChartMonths);
        const monthlySeverity = @js($monthlySeverity);
        const monthlyDanger = @js($monthlyDanger);
        const sampleMonthlyHistory = @js($sampleMonthlyHistory);
        const showSampleHistory = @js($showSampleHistory);
        const chartPalette = ['#2563EB', '#059669', '#D97706', '#DC2626', '#7C3AED', '#0891B2', '#DB2777', '#4B5563'];

        const monthFilter = document.getElementById('analytics-month-filter');
        monthFilter.addEventListener('change', function () {
            this.form.requestSubmit();
        });

        const dimensionSelect = document.getElementById('analytics-dimension');
        const initialDimension = chartDimensions[dimensionSelect.value];
        const barChart = new Chart(document.getElementById('analytics-bar-chart'), {
            type: 'bar',
            data: {
                labels: initialDimension.labels,
                datasets: [{
                    label: initialDimension.label,
                    data: initialDimension.values,
                    backgroundColor: initialDimension.values.map((value, index) => chartPalette[index % chartPalette.length]),
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
        const pieChart = new Chart(document.getElementById('analytics-pie-chart'), {
            type: 'pie',
            data: {
                labels: initialDimension.labels,
                datasets: [{
                    data: initialDimension.values,
                    backgroundColor: initialDimension.values.map((value, index) => chartPalette[index % chartPalette.length])
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        dimensionSelect.addEventListener('change', function () {
            const dimension = chartDimensions[this.value];
            barChart.data.labels = dimension.labels;
            barChart.data.datasets[0].label = dimension.label;
            barChart.data.datasets[0].data = dimension.values;
            barChart.data.datasets[0].backgroundColor = dimension.values.map((value, index) => chartPalette[index % chartPalette.length]);
            barChart.update();
            pieChart.data.labels = dimension.labels;
            pieChart.data.datasets[0].data = dimension.values;
            pieChart.data.datasets[0].backgroundColor = dimension.values.map((value, index) => chartPalette[index % chartPalette.length]);
            pieChart.update();
        });

        const reportedIncidentTotals = new Map(monthlyDistribution.map((row) => [row.month, Number(row.total)]));
        const sampleIncidentTotals = new Map(sampleMonthlyHistory.incidents.map((row) => [row.month, Number(row.total)]));
        const monthlyDistributionChart = new Chart(document.getElementById('monthly-distribution-chart'), {
            type: 'line',
            data: {
                labels: monthlyChartMonths,
                datasets: [
                    {
                        label: @js(__('Incidents')),
                        data: monthlyChartMonths.map((month) => reportedIncidentTotals.get(month) || 0),
                        borderColor: chartPalette[0],
                        backgroundColor: 'rgba(37, 99, 235, .12)',
                        fill: true,
                        tension: .25,
                        pointRadius: 4
                    },
                    ...(showSampleHistory ? [{
                        label: @js(__('Sample history (illustrative)')),
                        data: monthlyChartMonths.map((month) => sampleIncidentTotals.get(month) || 0),
                        borderColor: '#64748B',
                        backgroundColor: 'rgba(100, 116, 139, .08)',
                        borderDash: [6, 4],
                        fill: false,
                        tension: .25,
                        pointRadius: 3
                    }] : [])
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        function monthlyBreakdownData(rows, sampleRows, months) {
            const filteredRows = rows.filter((row) => months.includes(row.month));
            const filteredSampleRows = sampleRows.filter((row) => months.includes(row.month));
            const categories = [...new Set(rows.map((row) => row.label))];
            const totals = new Map(filteredRows.map((row) => [`${row.month}\u0000${row.label}`, Number(row.total)]));
            const sampleTotals = new Map(filteredSampleRows.map((row) => [`${row.month}\u0000${row.label}`, Number(row.total)]));
            const categoryColors = new Map(categories.map((category, index) => [category, chartPalette[index % chartPalette.length]]));
            const datasets = categories.map((category, index) => ({
                label: category,
                data: months.map((month) => totals.get(`${month}\u0000${category}`) || 0),
                borderColor: chartPalette[index % chartPalette.length],
                backgroundColor: chartPalette[index % chartPalette.length],
                tension: .25,
                pointRadius: 4
            }));

            if (showSampleHistory) {
                const sampleCategories = [...new Set(sampleRows.map((row) => row.label))];
                sampleCategories.forEach((category, index) => {
                    const categoryColor = categoryColors.get(category) || chartPalette[index % chartPalette.length];
                    datasets.push({
                        label: `${@js(__('Sample'))}: ${category}`,
                        data: months.map((month) => sampleTotals.get(`${month}\u0000${category}`) || 0),
                        borderColor: categoryColor,
                        backgroundColor: categoryColor,
                        borderDash: [6, 4],
                        tension: .25,
                        pointRadius: 3
                    });
                });
            }

            if (datasets.length === 0) {
                datasets.push({
                    label: @js(__('No data')),
                    data: months.map(() => 0),
                    borderColor: '#94A3B8',
                    backgroundColor: '#94A3B8',
                    pointRadius: 4
                });
            }

            return {
                labels: months,
                datasets: datasets
            };
        }

        function createMonthlyBreakdownChart(canvasId, rows, sampleRows) {
            return new Chart(document.getElementById(canvasId), {
                type: 'line',
                data: monthlyBreakdownData(rows, sampleRows, monthlyChartMonths),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const severityTrendChart = createMonthlyBreakdownChart(
            'severity-trend-chart',
            monthlySeverity,
            sampleMonthlyHistory.severity,
        );
        const dangerTrendChart = createMonthlyBreakdownChart(
            'danger-trend-chart',
            monthlyDanger,
            sampleMonthlyHistory.danger,
        );
    </script>
@endpush
