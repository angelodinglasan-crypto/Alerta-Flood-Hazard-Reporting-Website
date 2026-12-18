@extends('layouts.app')

@section('page-title', __('Community Incident Map'))

@section('content')
    <p role="note" style="margin: 0 0 12px; padding: 12px 16px; background: #EFF6FF; border-radius: 8px; color: #1E3A8A; font-size: 13px;">
        {{ __('This map shows community-submitted reports reviewed before publication. It is not an official flood-risk assessment or forecast, and locations may be incomplete or inaccurate. Follow official emergency advisories.') }}
    </p>
    <div style="background: white; padding: 16px; border-radius: 8px; border: 1px solid var(--border-color); display: block; width: 100%; height: 600px;">
        <div id="map" style="width: 100%; height: 100%; min-height: 500px; border-radius: 6px; z-index: 1;"></div>
    </div>
@endsection

@push('scripts')
    <script>
        const map = L.map('map').setView([13.411, 121.180], 15);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        window.addCalapanBoundary(map).catch(function (error) {
            console.error('Unable to display the Calapan boundary.', error);
        });

        const incidents = @js($incidents);

        incidents.forEach(incident => {
            const lat = incident.latitude;
            const lng = incident.longitude;

            const popupContent = document.createElement('div');
            const description = document.createElement('strong');
            description.textContent = incident.description || @json(__('No description provided.'));
            const severity = document.createElement('div');
            severity.textContent = incident.severity_name || @json(__('Unknown severity'));
            popupContent.append(description, severity);

            L.circleMarker([lat, lng], {
                radius: 10,
                fillColor: incident.severity_color || '#64748B',
                color: "#ffffff",
                weight: 2,
                opacity: 1,
                fillOpacity: 0.8
            }).addTo(map).bindPopup(popupContent);
        });

        const pinnedHazards = @js($pinnedHazards);
        pinnedHazards.forEach(function (pin) {
            const popupContent = document.createElement('div');
            const title = document.createElement('strong');
            const severity = document.createElement('div');
            title.textContent = @json(__('Pinned hazard'));
            severity.textContent = pin.severity_name || @json(__('Unknown severity'));
            popupContent.append(title, severity);

            L.circleMarker([pin.latitude, pin.longitude], {
                radius: 12,
                fillColor: pin.severity_color || '#64748B',
                color: '#FFFFFF',
                weight: 3,
                fillOpacity: 1
            }).addTo(map).bindPopup(popupContent);
        });

        setTimeout(function () { 
            map.invalidateSize(); 
        }, 500);
    </script>
@endpush