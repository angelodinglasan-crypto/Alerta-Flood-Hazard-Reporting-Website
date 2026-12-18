@extends('layouts.app')

@section('page-title', __('Assigned Incidents'))

@section('content')
    <style>
        .assigned-page { display: grid; gap: 14px; }
        .assigned-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
        .assigned-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .assigned-heading p { color: var(--text-muted); font-size: 13px; }
        .assigned-heading a { display: inline-flex; align-items: center; min-height: 38px; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 7px; color: var(--primary-blue); background: white; font-size: 13px; font-weight: 700; text-decoration: none; }
        .responder-layout { display: grid; grid-template-columns: 280px 1fr; gap: 20px; height: calc(100vh - 210px); min-height: 440px; }
        .filter-sidebar { background: white; border-radius: 8px; border: 1px solid var(--border-color); padding: 20px; overflow-y: auto; }
        .filter-section { margin-bottom: 24px; }
        .filter-title { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 12px; letter-spacing: 0.5px; }
        .filter-item { display: flex; justify-content: space-between; align-items: center; font-size: 13px; padding: 8px 0; color: var(--text-dark); border-bottom: 1px solid #F3F4F6; }
        .filter-item:last-child { border-bottom: none; }
        .filter-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 8px; }
        .map-and-list { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .reports-list { background: white; border-radius: 8px; border: 1px solid var(--border-color); padding: 20px; overflow-y: auto; }
        .report-card { border: 1px solid var(--border-color); border-radius: 8px; padding: 16px; margin-bottom: 12px; cursor: pointer; transition: all 0.2s; border-left: 4px solid var(--border-color); }
        .report-card:hover { border-color: var(--accent-blue); box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .report-card.selected { border-color: var(--accent-blue); background: #EEF4FF; }
        .report-id { font-size: 12px; font-weight: 700; color: var(--accent-blue); margin-bottom: 4px; display: block; }
        .report-desc { font-size: 14px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px; }
        .report-loc { font-size: 12px; color: var(--text-muted); margin-bottom: 8px; display: flex; align-items: center; gap: 4px;}
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; }
        .map-container { background: white; border-radius: 8px; border: 1px solid var(--border-color); padding: 10px; position: relative; }
        #responder-map { height: 100%; width: 100%; border-radius: 6px; z-index: 1; }
        .dispatch-action { background: var(--accent-blue); border: 0; border-radius: 5px; color: white; cursor: pointer; font-size: 12px; font-weight: 700; padding: 8px 11px; }
        .dispatch-action.resolve { background: #059669; }
        .report-card-meta { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 12px; }
        .verification-form { margin-top: 12px; }
        .verification-label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 6px; }
        .verification-input { display: block; width: 100%; max-width: 100%; font-size: 12px; }
        .verification-input::file-selector-button { margin-right: 8px; padding: 8px 10px; border: 1px solid var(--border-color); border-radius: 5px; background: #F9FAFB; color: var(--text-dark); }
        .upload-action { display: block; width: 100%; min-height: 40px; margin-top: 10px; }
        .field-report-form { display:grid; gap:8px; margin-top:12px; border-top:1px solid var(--border-color); padding-top:12px; }
        .field-report-form textarea,.field-report-form select,.field-report-form input[type="number"],.field-report-form input[type="file"] { width:100%; border:1px solid var(--border-color); border-radius:6px; padding:8px; font:inherit; }
        .field-report-checks { display:flex; flex-wrap:wrap; gap:12px; font-size:12px; }
        .medical-indicator { display:inline-block; margin-top:8px; background:#FEE2E2;color:#991B1B;border-radius:999px;padding:4px 8px;font-size:11px;font-weight:800; }

        @media (max-width: 900px) {
            .responder-layout { grid-template-columns: minmax(0, 1fr); height: auto; min-height: 0; gap: 12px; }
            .filter-sidebar { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; padding: 14px; }
            .filter-section { margin-bottom: 0; }
            .filter-section:last-child { grid-column: 1 / -1; }
            .map-and-list { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            .reports-list { overflow: visible; padding: 14px; }
            .map-container { height: 340px; }
            #responder-map { min-height: 300px; }
        }

        @media (max-width: 560px) {
            .assigned-heading { flex-direction: column; }
            .filter-sidebar { gap: 8px 12px; padding: 12px; }
            .filter-item { font-size: 12px; }
            .reports-list { padding: 12px; }
            .report-card { padding: 13px; }
            .report-card-meta { flex-direction: column; align-items: flex-start; }
            .map-container { height: 300px; padding: 8px; }
            #responder-map { min-height: 260px; }
        }
    </style>

    @if (session('success') || session('error'))
        <div style="background:{{ session('error') ? '#FEF2F2' : '#DEF7EC' }};color:{{ session('error') ? '#991B1B' : '#03543F' }};padding:12px;border-radius:6px;margin-bottom:16px;">
            {{ __(session('success') ?? session('error')) }}
        </div>
    @endif
    @if ($errors->any())
        <div style="background:#FEF2F2;color:#991B1B;padding:12px;border-radius:6px;margin-bottom:16px;">
            {{ __($errors->first()) }}
        </div>
    @endif

    <main class="assigned-page">
        <header class="assigned-heading">
            <div>
                <h1>{{ __('Assigned Incidents') }}</h1>
                <p>{{ __('Review your active deployments, verify conditions, and submit operational updates.') }}</p>
            </div>
            <a href="{{ route('responder.field-reports') }}">{{ __('View submitted field reports') }}</a>
        </header>

        <div class="responder-layout">
        <div class="filter-sidebar">
            <div class="filter-section">
                <div class="filter-title">{{ __('Status') }}</div>
                <div class="filter-item"><span><span class="filter-dot" style="background:#EF4444;"></span>{{ __('Active Incidents') }}</span> <strong>{{ $activeCount }}</strong></div>
            </div>
            <div class="filter-section">
                <div class="filter-title">{{ __('Priority (Severity)') }}</div>
                <div class="filter-item"><span><span class="filter-dot" style="background:#EF4444;"></span>{{ __('High') }}</span> <strong>{{ $highCount }}</strong></div>
                <div class="filter-item"><span><span class="filter-dot" style="background:#F59E0B;"></span>{{ __('Moderate') }}</span> <strong>{{ $moderateCount }}</strong></div>
                <div class="filter-item"><span><span class="filter-dot" style="background:#10B981;"></span>{{ __('Low') }}</span> <strong>{{ $lowCount }}</strong></div>
            </div>
            <div class="filter-section">
                <div class="filter-title">{{ __('Location') }}</div>
                <div class="filter-item"><span>{{ __('Calapan City') }}</span></div>
            </div>
        </div>

        <div class="map-and-list">
            <div class="reports-list" id="assigned-incidents">
                <h3 style="font-size: 16px; font-weight: 700; color: var(--primary-blue); margin-bottom: 16px;">{{ __('Assigned Incidents') }}</h3>
                
                @forelse($assignedIncidents as $incident)
                    <div id="dispatch-{{ $incident->dispatch_id }}" class="report-card {{ $loop->first ? 'selected' : '' }}" 
                         style="border-left-color: {{ $incident->severity_color }};"
                         data-lat="{{ $incident->latitude }}"
                         data-lng="{{ $incident->longitude }}"
                         data-description="{{ $incident->description }}"
                         data-color="{{ $incident->severity_color }}">
                        
                        <span class="report-id">AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</span>
                        <div class="report-desc">{{ __($incident->hazard_name ?? 'Hazard') }} - {{ Str::limit($incident->description, 40) }}</div>
                        
                        <div class="report-loc">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            {{ $incident->landmark ?? __('Calapan City') }}
                            </div>
                        </main>

                        <div class="report-card-meta">
                            <span class="badge" style="background: {{ $incident->severity_color }}20; color: {{ $incident->severity_color }};">
                                {{ __($incident->severity_name ?? 'Unknown') }} {{ __('Priority') }}
                            </span>
                            <span style="font-size: 11px; color: var(--text-muted); font-weight: 600;">
                                {{ $incident->team_name }} · {{ __('Assigned') }} {{ \Carbon\Carbon::parse($incident->assigned_at)->diffForHumans() }}
                            </span>
                        </div>
                        @if(isset($incident->medical_assistance_required) && $incident->medical_assistance_required)
                            <span class="medical-indicator">{{ __('Medical assistance required') }}</span>
                        @endif
                        <form class="field-report-form" method="POST" action="{{ route('responder.dispatches.field-report', $incident->dispatch_id) }}" enctype="multipart/form-data" onclick="event.stopPropagation()">
                            @csrf
                            <label for="actual-conditions-{{ $incident->dispatch_id }}">{{ __('Actual conditions observed') }}</label>
                            <textarea id="actual-conditions-{{ $incident->dispatch_id }}" name="actual_conditions" minlength="20" maxlength="5000" required placeholder="{{ __('Describe what responders observed at the location') }}"></textarea>
                            <label for="hazard-{{ $incident->dispatch_id }}">{{ __('Confirmed hazard type') }}</label>
                            <select id="hazard-{{ $incident->dispatch_id }}" name="confirmed_hazard_type_id" required>
                                @foreach($hazardTypes as $hazardType)
                                    <option value="{{ $hazardType->id }}" @selected((int) $incident->hazard_type_id === (int) $hazardType->id)>{{ $hazardType->name_en }}</option>
                                @endforeach
                            </select>
                            <label for="severity-{{ $incident->dispatch_id }}">{{ __('Verified severity') }}</label>
                            <select id="severity-{{ $incident->dispatch_id }}" name="verified_severity_id" required>
                                @foreach($severities as $severity)
                                    <option value="{{ $severity->id }}" @selected((int) $incident->severity_id === (int) $severity->id)>{{ $severity->name_en }}</option>
                                @endforeach
                            </select>
                            <label for="affected-{{ $incident->dispatch_id }}">{{ __('Number of affected individuals') }}</label>
                            <input id="affected-{{ $incident->dispatch_id }}" type="number" name="affected_individuals" min="0" max="1000000" value="0" required>
                            <div class="field-report-checks">
                                <label><input type="checkbox" name="evacuation_required" value="1"> {{ __('Evacuation required') }}</label>
                                <label><input type="checkbox" name="medical_assistance_required" value="1"> {{ __('Medical assistance required') }}</label>
                            </div>
                            <label for="observations-{{ $incident->dispatch_id }}">{{ __('Other observations') }}</label>
                            <textarea id="observations-{{ $incident->dispatch_id }}" name="other_observations" maxlength="5000"></textarea>
                            <label for="status-{{ $incident->dispatch_id }}">{{ __('Operation status') }}</label>
                            <select id="status-{{ $incident->dispatch_id }}" name="operation_status" required>
                                <option value="ongoing">{{ __('Ongoing') }}</option>
                                <option value="resolved">{{ __('Resolved') }}</option>
                            </select>
                            <label for="evidence-{{ $incident->dispatch_id }}">{{ __('Additional evidence') }}</label>
                            <input id="evidence-{{ $incident->dispatch_id }}" type="file" name="field_evidence[]" accept="image/jpeg,image/png,image/webp" capture="environment" multiple>
                            <button class="dispatch-action resolve upload-action" type="submit">
                                {{ __('Submit field report') }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div style="text-align: center; color: gray; margin-top: 40px;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="2" style="margin-bottom: 12px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        <h4 style="color: var(--primary-blue);">{{ __('No Active Assignments') }}</h4>
                        <p style="font-size: 13px;">{{ __('You have no pending reports to respond to.') }}</p>
                    </div>
                @endforelse

            </div>

            <div class="map-container" id="incident-map">
                <div id="responder-map"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const map = L.map('responder-map').setView([13.411, 121.180], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        window.addCalapanBoundary(map).catch(function (error) {
            console.error('Unable to display the Calapan boundary.', error);
        });

        const mapIncidents = @json($mapIncidents);

        mapIncidents.forEach(incident => {
            const color = incident.severity_color || '#1D4ED8';
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const description = document.createElement('div');
            title.textContent = `AL-${String(incident.id).padStart(4, '0')}`;
            description.textContent = incident.description || '';
            popup.append(title, description);

            L.circleMarker([incident.latitude, incident.longitude], {
                radius: 8, fillColor: color, color: '#FFFFFF',
                weight: 2, opacity: 1, fillOpacity: 0.8
            }).addTo(map).bindPopup(popup);
        });

        let currentMarker = null;
        document.querySelectorAll('.report-card').forEach(function (card) {
            card.addEventListener('click', function () {
                showOnMap(
                    Number(card.dataset.lat),
                    Number(card.dataset.lng),
                    card.dataset.description || '',
                    card.dataset.color || '#1D4ED8'
                );
            });
        });

        function showOnMap(lat, lng, description, color) {
            if (currentMarker) map.removeLayer(currentMarker);
            map.flyTo([lat, lng], 16, { duration: 1.5 });
            currentMarker = L.circleMarker([lat, lng], {
                radius: 12,
                fillColor: color,
                color: '#FFFFFF',
                weight: 3,
                fillOpacity: 0.9
            }).addTo(map);

            const popup = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = @json(__('YOUR ASSIGNMENT:'));
            popup.append(title, document.createElement('br'), document.createTextNode(description));
            currentMarker.bindPopup(popup).openPopup();
        }

        @if($assignedIncidents->count() > 0)
            const firstIncident = @json($assignedIncidents->first());
            showOnMap(firstIncident.latitude, firstIncident.longitude, firstIncident.description, firstIncident.severity_color);
        @endif

        setTimeout(() => { map.invalidateSize(); }, 500);
    </script>
@endpush