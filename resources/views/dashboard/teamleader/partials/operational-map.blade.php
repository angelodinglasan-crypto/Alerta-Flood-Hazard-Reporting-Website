<style>
    .operational-layout { display: grid; grid-template-columns: minmax(270px, 320px) minmax(0, 1fr); gap: 16px; align-items: start; }
    .operational-sidebar { display: grid; gap: 14px; min-width: 0; }
    .operational-panel, .operational-map-panel { min-width: 0; padding: 16px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
    .operational-panel h2, .operational-map-panel h2 { margin-bottom: 12px; color: var(--primary-blue); font-size: 15px; }
    .operational-panel-title { margin-bottom: 12px; color: var(--text-muted); font-size: 12px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
    .operational-assignment { padding: 10px; border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 6px; }
    .operational-assignment + .operational-assignment { margin-top: 8px; }
    .operational-assignment header { display: flex; justify-content: space-between; gap: 8px; }
    .operational-assignment strong { color: var(--primary-blue); font-size: 12px; }
    .operational-assignment span, .operational-assignment p, .operational-empty, .pin-location-help, .pin-location-status { color: var(--text-muted); font-size: 11px; line-height: 1.45; }
    .operational-assignment span { text-align: right; }
    .operational-assignment p { margin-top: 6px; }
    .operational-empty { margin: 0; }
    .pin-form { display: grid; gap: 9px; }
    .pin-form label { display: grid; gap: 4px; color: var(--text-dark); font-size: 12px; font-weight: 700; }
    .pin-form input, .pin-form textarea, .pin-form select { width: 100%; min-width: 0; border: 1px solid var(--border-color); border-radius: 6px; padding: 9px; font: inherit; font-size: 13px; }
    .pin-form textarea { min-height: 74px; resize: vertical; }
    .pin-form button { min-height: 40px; border: 0; border-radius: 6px; background: var(--accent-blue); color: white; font-weight: 700; cursor: pointer; }
    .pin-location-help, .pin-location-status { margin: 0; }
    .pin-location-status { color: var(--primary-blue); font-weight: 700; }
    .operational-map-panel { display: flex; flex-direction: column; min-height: 600px; }
    #teamleader-operational-map { width: 100%; min-height: 550px; flex: 1; border-radius: 6px; z-index: 1; }

    @media (max-width: 900px) {
        .operational-layout { grid-template-columns: minmax(0, 1fr); }
        .operational-sidebar { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; }
        .operational-map-panel { min-height: 430px; }
        #teamleader-operational-map { min-height: 390px; }
    }

    @media (max-width: 560px) {
        .operational-sidebar { grid-template-columns: minmax(0, 1fr); }
        .operational-panel, .operational-map-panel { padding: 12px; }
        .operational-map-panel { min-height: 340px; }
        #teamleader-operational-map { min-height: 300px; }
    }
</style>

<div class="operational-layout">
    <aside class="operational-sidebar">
        <section class="operational-panel" aria-labelledby="team-assignments-title">
            <h2 id="team-assignments-title" class="operational-panel-title">{{ __('Team Assignments') }}</h2>
            @forelse ($assignedIncidents as $incident)
                <article class="operational-assignment" style="border-left-color:{{ $incident->severity_color ?? '#64748B' }};">
                    <header>
                        <strong>AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} · {{ $incident->team_name }}</strong>
                        <span>{{ __('Awaiting responder verification') }}</span>
                    </header>
                    <p>{{ __($incident->hazard_name ?? 'Reported incident') }} · {{ Str::limit($incident->description, 90) }}</p>
                    <p>{{ $incident->landmark ?: __('Location not provided') }} · {{ __($incident->severity_name ?? 'Unknown severity') }}</p>
                </article>
            @empty
                <p class="operational-empty">{{ __('No active assignments for your response teams.') }}</p>
            @endforelse
        </section>

        <section class="operational-panel" aria-labelledby="operational-pin-title">
            <h2 id="operational-pin-title" class="operational-panel-title">{{ __('Operational Map Pin') }}</h2>
            @if ($teams->isEmpty())
                <p class="operational-empty">{{ __('No active team is linked to this account.') }}</p>
            @else
                <form class="pin-form" method="POST" action="{{ route('teamleader.pins.store') }}">
                    @csrf
                    <label>
                        {{ __('Team') }}
                        <select name="team_id" required>
                            @foreach ($teams as $team)
                                <option value="{{ $team->id }}" @selected((string) old('team_id', $teams->first()->id) === (string) $team->id)>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        {{ __('Associated incident') }}
                        <select name="incident_report_id">
                            <option value="" @selected(old('incident_report_id') === null || old('incident_report_id') === '')>{{ __('Operational pin only') }}</option>
                            @foreach ($assignedIncidents as $incident)
                                <option value="{{ $incident->id }}" @selected((string) old('incident_report_id') === (string) $incident->id)>AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Pin title') }}<input name="title" maxlength="150" value="{{ old('title') }}" required></label>
                    <label>
                        {{ __('Pin type') }}
                        <select name="pin_type" required>
                            <option value="other" @selected(old('pin_type', 'other') === 'other')>{{ __('Other') }}</option>
                            <option value="hazard" @selected(old('pin_type') === 'hazard')>{{ __('Hazard') }}</option>
                            <option value="evacuation" @selected(old('pin_type') === 'evacuation')>{{ __('Evacuation') }}</option>
                            <option value="checkpoint" @selected(old('pin_type') === 'checkpoint')>{{ __('Checkpoint') }}</option>
                            <option value="medical" @selected(old('pin_type') === 'medical')>{{ __('Medical') }}</option>
                        </select>
                    </label>
                    <p class="pin-location-help">{{ __('Click the map to choose the pin location, or enter coordinates below.') }}</p>
                    <label>{{ __('Latitude') }}<input id="pin-latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ old('latitude', '13.4110000') }}" required></label>
                    <label>{{ __('Longitude') }}<input id="pin-longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ old('longitude', '121.1800000') }}" required></label>
                    <p class="pin-location-status" id="pin-location-status" role="status" aria-live="polite"></p>
                    <label>{{ __('Description') }}<textarea name="description" maxlength="5000">{{ old('description') }}</textarea></label>
                    <button type="submit">{{ __('Create operational pin') }}</button>
                </form>
            @endif
        </section>
    </aside>

    <section class="operational-map-panel" aria-labelledby="live-hazard-map-title">
        <h2 id="live-hazard-map-title">{{ __('Live Hazard Map') }}</h2>
        <div id="teamleader-operational-map" role="img" aria-label="{{ __('Map of active incidents, team assignments, and operational pins') }}"></div>
    </section>
</div>

@push('scripts')
    <script>
        const map = L.map('teamleader-operational-map').setView([13.411, 121.180], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        window.addCalapanBoundary(map).catch(function (error) {
            console.error('Unable to display the Calapan boundary.', error);
        });

        const incidents = @json($mapIncidents);
        incidents.forEach(function (incident) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const description = document.createElement('div');
            title.textContent = `AL-${String(incident.id).padStart(4, '0')}`;
            description.textContent = incident.description || '';
            popup.append(title, description);

            L.circleMarker([incident.latitude, incident.longitude], {
                radius: 7,
                fillColor: incident.severity_color || '#64748B',
                color: '#FFFFFF',
                weight: 2,
                fillOpacity: 0.72
            }).addTo(map).bindPopup(popup);
        });

        const assignedIncidents = @json($assignedIncidents);
        const assignmentMarkers = [];
        assignedIncidents.forEach(function (incident) {
            const latitude = Number(incident.latitude);
            const longitude = Number(incident.longitude);

            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                return;
            }

            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const details = document.createElement('div');
            title.textContent = `AL-${String(incident.id).padStart(4, '0')} · ${incident.team_name}`;
            details.textContent = `${incident.severity_name || ''} · ${incident.description || ''}`;
            popup.append(title, details);

            const marker = L.circleMarker([latitude, longitude], {
                radius: 11,
                fillColor: incident.severity_color || '#1D4ED8',
                color: '#FFFFFF',
                weight: 3,
                fillOpacity: 1
            }).addTo(map).bindPopup(popup);
            assignmentMarkers.push(marker);
        });

        const operationalPins = @json($operationalPins);
        operationalPins.forEach(function (pin) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const details = document.createElement('div');
            title.textContent = `${pin.title} · ${pin.team_name || ''}`;
            details.textContent = pin.pin_type === 'hazard'
                ? `${pin.severity_name || @json(__('Unknown severity'))} · ${pin.description || ''}`
                : pin.description || '';
            popup.append(title, details);

            L.circleMarker([pin.latitude, pin.longitude], {
                radius: 9,
                fillColor: pin.pin_type === 'hazard'
                    ? (pin.severity_color || '#64748B')
                    : pin.pin_type === 'medical' ? '#DC2626' : '#7C3AED',
                color: '#FFFFFF',
                weight: 2,
                fillOpacity: 0.95
            }).addTo(map).bindPopup(popup);
        });

        if (assignmentMarkers.length > 0) {
            map.fitBounds(L.featureGroup(assignmentMarkers).getBounds().pad(0.25), { maxZoom: 15 });
            assignmentMarkers[0].openPopup();
        }

        const pinLatitudeInput = document.getElementById('pin-latitude');
        const pinLongitudeInput = document.getElementById('pin-longitude');
        const pinLocationStatus = document.getElementById('pin-location-status');

        if (pinLatitudeInput && pinLongitudeInput && pinLocationStatus) {
            let selectedPinMarker = null;
            const selectedLocationLabel = @json(__('Pin location selected'));

            function updateSelectedPinLocation(latitude, longitude) {
                pinLatitudeInput.value = latitude.toFixed(7);
                pinLongitudeInput.value = longitude.toFixed(7);
                pinLocationStatus.textContent = `${selectedLocationLabel}: ${pinLatitudeInput.value}, ${pinLongitudeInput.value}`;

                if (selectedPinMarker) {
                    map.removeLayer(selectedPinMarker);
                }

                selectedPinMarker = L.circleMarker([latitude, longitude], {
                    radius: 10,
                    fillColor: '#1D4ED8',
                    color: '#FFFFFF',
                    weight: 3,
                    fillOpacity: 0.95
                }).addTo(map);
            }

            function clearSelectedPinLocation() {
                if (selectedPinMarker) {
                    map.removeLayer(selectedPinMarker);
                    selectedPinMarker = null;
                }

                pinLocationStatus.textContent = '';
            }

            function updatePinMarkerFromInputs() {
                if (pinLatitudeInput.value === '' || pinLongitudeInput.value === '') {
                    clearSelectedPinLocation();
                    return;
                }

                const latitude = Number(pinLatitudeInput.value);
                const longitude = Number(pinLongitudeInput.value);
                if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                    || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
                    clearSelectedPinLocation();
                    return;
                }

                updateSelectedPinLocation(latitude, longitude);
            }

            map.on('click', function (event) {
                updateSelectedPinLocation(event.latlng.lat, event.latlng.lng);
            });
            pinLatitudeInput.addEventListener('change', updatePinMarkerFromInputs);
            pinLongitudeInput.addEventListener('change', updatePinMarkerFromInputs);
            updatePinMarkerFromInputs();
        }

        setTimeout(function () { map.invalidateSize(); }, 500);
    </script>
@endpush
