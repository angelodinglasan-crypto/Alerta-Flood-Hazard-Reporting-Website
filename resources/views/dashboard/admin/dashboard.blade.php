@extends('layouts.app')

@section('page-title', __('Administrator Dashboard'))

@section('content')
    <style>
        /* Header & Controls */
        .dash-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; }
        .dash-title { font-size: 24px; font-weight: 800; color: var(--primary-blue); margin-bottom: 4px; }
        .dash-subtitle { font-size: 13px; color: var(--text-muted); }
        .dash-export-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn-export { background: white; border: 1px solid var(--border-color); color: var(--primary-blue); padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; text-decoration: none; display: flex; align-items: center; gap: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .btn-export:hover { background: #F9FAFB; }

        /* Panel Styles */
        .panel { background: white; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); }
        .panel-header { font-size: 15px; font-weight: 700; color: var(--primary-blue); margin-bottom: 16px; }
        #admin-map { height: 420px; width: 100%; border-radius: 8px; z-index: 1; }

        .incident-map-section { margin-bottom: 24px; }
        .incident-map-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .map-legend { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 12px; color: var(--text-muted); font-size: 12px; }
        .map-legend-item { display: inline-flex; align-items: center; gap: 7px; }
        .hazard-legend-pin { width: 12px; height: 12px; border-radius: 50%; background: linear-gradient(135deg, #16A34A 0 25%, #FACC15 25% 50%, #EF4444 50% 75%, #7E22CE 75% 100%); border: 2px solid white; box-shadow: 0 0 0 1px #6B7280; }
        .evacuation-center-icon { background: #0F766E; border: 2px solid white; border-radius: 50%; box-shadow: 0 1px 5px rgba(0, 0, 0, .45); color: white; font-size: 12px; font-weight: 800; line-height: 22px; text-align: center; }

        /* Charts Grid (2 columns) */
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        
        /* Donut Chart specific layout */
        .donut-layout { display: flex; align-items: center; justify-content: center; gap: 30px; }
        .donut-container { width: 180px; height: 180px; position: relative; }
        .donut-legend { display: flex; flex-direction: column; gap: 12px; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); }
        .legend-dot { width: 12px; height: 12px; border-radius: 50%; }
        .report-stat-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
        .report-stat-card { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 16px; }
        .report-stat-card strong { display: block; font-size: 22px; color: var(--primary-blue); }
        .report-stat-card span { color: var(--text-muted); font-size: 12px; }
        .pending-sidebar { margin-bottom: 20px; border-left: 4px solid #F59E0B; }
        .pending-sidebar-list { display: grid; gap: 8px; }
        .pending-sidebar a { color: var(--accent-blue); text-decoration: none; font-size: 13px; }

        @media (max-width: 900px) {
            .charts-grid { grid-template-columns: 1fr; }
            .donut-layout { flex-direction: column; }
            .report-stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 520px) {
            .dash-header { align-items: flex-start; flex-direction: column; gap: 12px; }
            .dash-export-actions { width: 100%; }
            .dash-export-actions .btn-export { flex: 1; justify-content: center; }
            .incident-map-header { align-items: flex-start; flex-direction: column; gap: 0; }
            #admin-map { height: 340px; }
            .report-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>

    <!-- Header Area -->
    <div class="dash-header">
        <div>
            <h1 class="dash-title">{{ __('Administrator dashboard') }}</h1>
            <p class="dash-subtitle">{{ __('Barangay Bucayao, Calapan City • Response operations overview') }}</p>
        </div>
        <nav class="dash-export-actions" aria-label="{{ __('Export reports') }}">
            <a href="{{ route('admin.export.csv') }}" class="btn-export">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                {{ __('Export CSV') }}
            </a>
            <a href="{{ route('admin.export.pdf') }}" class="btn-export">
                {{ __('Export PDF') }}
            </a>
        </nav>
    </div>

    <div class="report-stat-grid" aria-label="{{ __('Incident report summary') }}">
        <a class="report-stat-card" href="{{ route('review.index', ['status' => 'all']) }}" style="text-decoration:none;">
            <strong>{{ $reportStats['total'] }}</strong><span>{{ __('Total Reports') }}</span>
        </a>
        <a class="report-stat-card" href="{{ route('review.index', ['status' => 'pending']) }}" style="text-decoration:none;">
            <strong>{{ $reportStats['pending'] }}</strong><span>{{ __('Pending Reports') }}</span>
        </a>
        <a class="report-stat-card" href="{{ route('review.index', ['status' => 'approved']) }}" style="text-decoration:none;">
            <strong>{{ $reportStats['approved'] }}</strong><span>{{ __('Approved Reports') }}</span>
        </a>
        <a class="report-stat-card" href="{{ route('review.rejected') }}" style="text-decoration:none;">
            <strong>{{ $reportStats['rejected'] }}</strong><span>{{ __('Rejected Reports') }}</span>
        </a>
        <div class="report-stat-card"><strong>{{ $reportStats['ongoing'] }}</strong><span>{{ __('Ongoing Incidents') }}</span></div>
        <div class="report-stat-card"><strong>{{ $reportStats['resolved'] }}</strong><span>{{ __('Resolved Incidents') }}</span></div>
    </div>

    <aside class="panel pending-sidebar" aria-labelledby="pending-sidebar-title">
        <h2 class="panel-header" id="pending-sidebar-title">{{ __('Pending Reports') }}</h2>
        <div class="pending-sidebar-list">
            @forelse($pendingReports as $pendingReport)
                <a href="{{ route('review.show', $pendingReport->id) }}">
                    AL-{{ str_pad($pendingReport->id, 4, '0', STR_PAD_LEFT) }} - {{ \Illuminate\Support\Str::limit($pendingReport->description, 70) }}
                </a>
            @empty
                <span style="color:var(--text-muted); font-size:13px;">{{ __('No pending reports.') }}</span>
            @endforelse
        </div>
    </aside>

    <section class="incident-map-section" aria-labelledby="incident-map-title">
        <div class="incident-map-header">
            <h2 class="panel-header" id="incident-map-title">{{ __('Incident map') }}</h2>
        </div>
        <div id="admin-map" role="group" aria-label="{{ __('Interactive map showing active hazard reports and evacuation centers') }}"></div>
        <div class="map-legend" aria-label="{{ __('Map legend') }}">
            <span class="map-legend-item"><span class="hazard-legend-pin"></span> {{ __('Hazard reports (color indicates severity)') }}</span>
            <span class="map-legend-item"><span class="evacuation-center-icon" style="width: 24px; height: 24px;">E</span> {{ __('Evacuation centers') }}</span>
        </div>
    </section>

    <!-- Charts Grid Row 1: Bar & Line -->
    <div class="charts-grid">
        <div class="panel">
            <div class="panel-header">{{ __('Incidents per category') }}</div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">{{ __('Are incidents rising?') }}</div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="yearlyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Charts Grid Row 2: Donut Charts -->
    <div class="charts-grid">
        
        <!-- Donut 1: Verification Status -->
        <div class="panel">
            <div class="panel-header">{{ __('Deployment verification status') }}</div>
            <div class="donut-layout">
                <div class="donut-container">
                    <canvas id="successDonut"></canvas>
                </div>
                <div class="donut-legend">
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #1D4ED8;"></span>
                        {{ __('Completed with evidence') }} ({{ $deploymentStats['verifiedDeployments'] }})
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #93C5FD;"></span>
                        {{ __('Awaiting evidence') }} ({{ $deploymentStats['awaitingVerification'] }})
                    </div>
                </div>
            </div>
        </div>

        <!-- Donut 2: Team Deployment Status -->
        <div class="panel">
            <div class="panel-header">{{ __('Team deployment status') }}</div>
            <div class="donut-layout">
                <div class="donut-container">
                    <canvas id="statusDonut"></canvas>
                </div>
                <div class="donut-legend">
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #F59E0B;"></span>
                        {{ __('In action') }} ({{ $deploymentStats['teamsInAction'] }})
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #10B981;"></span>
                        {{ __('Available') }} ({{ $deploymentStats['availableTeams'] }})
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <!-- Load Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // ==========================================
        // 1. LEAFLET MAP SETUP
        // ==========================================
        const map = L.map('admin-map').setView([13.411, 121.180], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        window.addCalapanBoundary(map).catch(function (error) {
            console.error('Unable to display the Calapan boundary.', error);
        });

        const hazards = @js($hazards);
        hazards.forEach(function (hazard) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const description = document.createElement('div');
            title.textContent = @json(__('Hazard report'));
            description.textContent = hazard.description;
            popup.append(title, description);

            L.circleMarker([hazard.latitude, hazard.longitude], {
                radius: 9,
                fillColor: hazard.severity_color || '#64748B',
                color: '#FFFFFF',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(map).bindPopup(popup);
        });

        const pinnedHazards = @js($pinnedHazards);
        pinnedHazards.forEach(function (pin) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const severity = document.createElement('div');
            const description = document.createElement('div');
            title.textContent = `${@json(__('Pinned hazard'))}: ${pin.title}`;
            severity.textContent = pin.severity_name || @json(__('Unknown severity'));
            description.textContent = pin.description || '';
            popup.append(title, severity, description);

            L.circleMarker([pin.latitude, pin.longitude], {
                radius: 12,
                fillColor: pin.severity_color || '#64748B',
                color: '#FFFFFF',
                weight: 3,
                fillOpacity: 1
            }).addTo(map).bindPopup(popup);
        });

        const evacuationIcon = L.divIcon({
            className: 'evacuation-center-icon',
            html: 'E',
            iconSize: [26, 26],
            iconAnchor: [13, 13]
        });
        const evacuationCenters = @js($evacuationCenters);
        evacuationCenters.forEach(function (center) {
            const popup = document.createElement('div');
            const name = document.createElement('strong');
            const address = document.createElement('div');
            const status = document.createElement('div');
            name.textContent = center.name;
            address.textContent = center.address || '';
            status.textContent = `${@json(__('Status'))}: ${center.status}`;
            popup.append(name, address, status);

            L.marker([center.latitude, center.longitude], { icon: evacuationIcon })
                .addTo(map)
                .bindPopup(popup);
        });

        setTimeout(function () { map.invalidateSize(); }, 500);

        // ==========================================
        // 2. BAR CHART (Categories)
        // ==========================================
        const categoryData = @json($incidentsByCategory);
        const categoryLabels = categoryData.map(item => `${@json(__('Type'))} ${item.hazard_type_id}`);
        const categoryValues = categoryData.map(item => item.total);

        new Chart(document.getElementById('categoryChart'), {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [{
                    label: @json(__('Incidents')),
                    data: categoryValues,
                    backgroundColor: '#3B82F6',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

        // ==========================================
        // 3. LINE CHART (Yearly Trend)
        // ==========================================
        const yearlyData = @json($incidentsByYear);
        const yearlyLabels = yearlyData.map(item => item.year);
        const yearlyValues = yearlyData.map(item => item.total);

        new Chart(document.getElementById('yearlyChart'), {
            type: 'line',
            data: {
                labels: yearlyLabels,
                datasets: [{
                    label: @json(__('Reports')),
                    data: yearlyValues,
                    borderColor: '#1D4ED8',
                    backgroundColor: 'rgba(29, 78, 216, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

        // ==========================================
        // 4. DONUT CHART 1 (Deployments)
        // ==========================================
        new Chart(document.getElementById('successDonut'), {
            type: 'doughnut',
            data: {
                labels: [@json(__('Completed with evidence')), @json(__('Awaiting evidence'))],
                datasets: [{
                    data: [{{ $deploymentStats['verifiedDeployments'] }}, {{ $deploymentStats['awaitingVerification'] }}],
                    backgroundColor: ['#1D4ED8', '#93C5FD'],
                    borderWidth: 0,
                    cutout: '75%' // Makes it a thin donut
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

        // ==========================================
        // 5. DONUT CHART 2 (Team Status)
        // ==========================================
        new Chart(document.getElementById('statusDonut'), {
            type: 'doughnut',
            data: {
                labels: [@json(__('In action')), @json(__('Available'))],
                datasets: [{
                    data: [{{ $deploymentStats['teamsInAction'] }}, {{ $deploymentStats['availableTeams'] }}],
                    backgroundColor: ['#F59E0B', '#10B981'],
                    borderWidth: 0,
                    cutout: '75%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

    </script>
@endpush