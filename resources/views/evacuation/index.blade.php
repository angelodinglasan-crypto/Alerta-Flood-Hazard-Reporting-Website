@extends('layouts.app')

@section('page-title', __('Evacuation Centers'))

@section('content')
    <style>
        .layout { display: grid; grid-template-columns: minmax(0, 1fr) 350px; gap: 20px; }
        .map-box { background: white; border-radius: 8px; border: 1px solid var(--border-color); padding: 10px; }
        #evac-map { height: 600px; width: 100%; border-radius: 8px; z-index: 1; }

        .list-box { background: white; border-radius: 8px; border: 1px solid var(--border-color); padding: 16px; height: 600px; overflow-y: auto; }
        .center-card { display: block; width: 100%; border: 0; border-bottom: 1px solid var(--border-color); padding: 16px 0; background: transparent; color: inherit; font: inherit; text-align: left; cursor: pointer; transition: background 0.2s; }
        .center-card:hover { background: #F9FAFB; }
        .center-card:focus-visible { outline: 2px solid var(--accent-blue); outline-offset: 2px; }
        .center-card:last-child { border-bottom: none; }
        .center-name { font-size: 15px; font-weight: 700; color: var(--primary-blue); }
        .center-type { font-size: 11px; color: var(--accent-blue); font-weight: 700; text-transform: uppercase; margin-bottom: 4px; }
        .directions-status { min-height: 36px; margin-top: 12px; color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .directions-steps { padding-left: 22px; color: var(--text-dark); font-size: 12px; line-height: 1.6; }
        .directions-steps li { padding: 3px 0; }
        .directions-button { margin-top: 8px; padding: 7px 10px; border: 0; border-radius: 6px; background: var(--accent-blue); color: white; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }

        @media (max-width: 900px) {
            .layout { grid-template-columns: 1fr; }
            #evac-map { height: 420px; }
            .list-box { height: auto; max-height: 460px; }
        }
    </style>

    <div class="layout">
        <div class="map-box">
            <div id="evac-map" aria-label="{{ __('Map of evacuation centers') }}"></div>
        </div>

        <div class="list-box">
            <h2 style="font-size: 18px; margin-bottom: 6px; color: var(--primary-blue);">{{ __('Available Shelters') }}</h2>
            <p style="font-size:12px;color:var(--text-muted);margin-bottom:10px;">{{ __('View-only map. Only administrators can manage evacuation centers.') }}</p>
            <p style="font-size:12px;color:var(--text-muted);margin-bottom:10px;">{{ __('Select a shelter to request your location and draw a driving route. Your location and the destination are shared with OSRM to calculate the route.') }}</p>
            <p role="note" style="font-size:12px;color:#92400E;background:#FFFBEB;padding:10px;border-radius:8px;margin-bottom:12px;">{{ __('Routes use public road-map data and may not reflect flooding or road closures. Follow official emergency instructions and avoid unsafe roads.') }}</p>
            
            @forelse($centers as $center)
                <button type="button" class="center-card" data-lat="{{ $center->latitude }}" data-lng="{{ $center->longitude }}" data-name="{{ $center->name }}">
                    <div class="center-type">{{ __(ucwords(str_replace('_', ' ', $center->type ?? 'school'))) }}</div>
                    <div class="center-name">{{ $center->name }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">📍 {{ $center->address }}</div>
                    <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 12px;">
                        <span style="color: #10B981; font-weight: 700;">{{ __(ucfirst($center->status)) }}</span>
                        <span style="color: var(--text-muted);">{{ $center->current_occupancy }} / {{ $center->capacity }} {{ __('occupancy') }}</span>
                    </div>
                </button>
            @empty
                <div style="text-align: center; color: gray; padding: 20px;">{{ __('No centers found.') }}</div>
            @endforelse
            <p id="directions-status" class="directions-status" role="status" aria-live="polite"></p>
            <ol id="directions-steps" class="directions-steps" aria-label="{{ __('Driving directions') }}"></ol>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const map = L.map('evac-map').setView([13.411, 121.180], 14);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

            const icons = {
                school: L.divIcon({ className: 'custom-icon', html: '<div style="background:#3B82F6; color:white; padding:4px; border-radius:50%; font-size:18px;">🏫</div>', iconSize: [30, 30] }),
                gymnasium: L.divIcon({ className: 'custom-icon', html: '<div style="background:#F59E0B; color:white; padding:4px; border-radius:50%; font-size:18px;">🏀</div>', iconSize: [30, 30] }),
                barangay_hall: L.divIcon({ className: 'custom-icon', html: '<div style="background:#10B981; color:white; padding:4px; border-radius:50%; font-size:18px;">🏛️</div>', iconSize: [30, 30] }),
                other: L.divIcon({ className: 'custom-icon', html: '<div style="background:#6B7280; color:white; padding:4px; border-radius:50%; font-size:18px;">🏢</div>', iconSize: [30, 30] })
            };

            const centers = @json($centers);
            const directionsStatus = document.getElementById('directions-status');
            const directionsSteps = document.getElementById('directions-steps');
            let activeRoute = null;
            let originMarker = null;

            function currentPosition() {
                return new Promise(function (resolve, reject) {
                    if (!navigator.geolocation) {
                        reject({ code: 0 });
                        return;
                    }

                    navigator.geolocation.getCurrentPosition(resolve, reject, {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 60000
                    });
                });
            }

            function locationErrorMessage(error) {
                if (error.code === 1) {
                    return @json(__('Location permission was denied. Allow location access in your browser and try again.'));
                }

                if (error.code === 2) {
                    return @json(__('Your current location could not be determined. Try again when location services are available.'));
                }

                if (error.code === 3) {
                    return @json(__('The location request timed out. Please try again.'));
                }

                return @json(__('This browser does not support location access.'));
            }

            function formatDistance(meters) {
                return meters >= 1000 ? `${(meters / 1000).toFixed(1)} km` : `${Math.round(meters)} m`;
            }

            function describeStep(step) {
                const maneuver = step.maneuver || {};
                const type = maneuver.type || 'continue';
                const modifier = maneuver.modifier ? ` ${maneuver.modifier}` : '';
                const roadName = step.name ? ` onto ${step.name}` : '';
                let instruction;

                if (type === 'depart') {
                    instruction = @json(__('Start'));
                } else if (type === 'arrive') {
                    instruction = @json(__('Arrive at the shelter'));
                } else if (type === 'turn') {
                    instruction = `${@json(__('Turn'))}${modifier}`;
                } else if (type === 'roundabout' || type === 'rotary') {
                    instruction = `${@json(__('At the roundabout'))}${maneuver.exit ? `, ${@json(__('take exit'))} ${maneuver.exit}` : ''}`;
                } else if (type === 'fork') {
                    instruction = `${@json(__('Keep'))}${modifier}`;
                } else {
                    instruction = `${type.charAt(0).toUpperCase()}${type.slice(1).replace(/_/g, ' ')}${modifier}`;
                }

                return `${instruction}${roadName} for ${formatDistance(step.distance)}`;
            }

            async function showDirections(center) {
                const destinationLatitude = Number(center.latitude);
                const destinationLongitude = Number(center.longitude);

                directionsStatus.textContent = `${@json(__('Getting your location for directions to'))} ${center.name}...`;
                directionsSteps.replaceChildren();

                if (activeRoute) {
                    map.removeLayer(activeRoute);
                    activeRoute = null;
                }
                if (originMarker) {
                    map.removeLayer(originMarker);
                    originMarker = null;
                }

                let position;

                try {
                    position = await currentPosition();
                } catch (error) {
                    directionsStatus.textContent = locationErrorMessage(error);
                    return;
                }

                const routeUrl = `https://router.project-osrm.org/route/v1/driving/${position.coords.longitude},${position.coords.latitude};${destinationLongitude},${destinationLatitude}?overview=full&geometries=geojson&steps=true`;
                let response;
                let routeData;

                try {
                    response = await fetch(routeUrl);
                    if (!response.ok) {
                        throw new Error(`Routing service returned HTTP ${response.status}.`);
                    }
                    routeData = await response.json();
                } catch (error) {
                    console.error('Unable to retrieve evacuation center directions.', error);
                    directionsStatus.textContent = @json(__('Directions could not be retrieved. Check your connection and try again.'));
                    return;
                }

                if (routeData.code !== 'Ok' || !routeData.routes || routeData.routes.length === 0) {
                    directionsStatus.textContent = `${@json(__('No driving route was found to'))} ${center.name}.`;
                    return;
                }

                const route = routeData.routes[0];
                originMarker = L.circleMarker([position.coords.latitude, position.coords.longitude], {
                    radius: 7,
                    color: '#0B2545',
                    fillColor: '#FFFFFF',
                    fillOpacity: 1
                }).addTo(map).bindPopup(@json(__('Your location')));
                activeRoute = L.geoJSON(route.geometry, {
                    style: { color: '#1D4ED8', weight: 6, opacity: 0.85 }
                }).addTo(map);
                map.fitBounds(activeRoute.getBounds(), { padding: [30, 30] });

                const minutes = Math.ceil(route.duration / 60);
                directionsStatus.textContent = `${@json(__('Driving route to'))} ${center.name}: ${formatDistance(route.distance)}, ${@json(__('about'))} ${minutes} ${@json(__('min.'))}`;
                route.legs.forEach(function (leg) {
                    leg.steps.forEach(function (step) {
                        const item = document.createElement('li');
                        item.textContent = describeStep(step);
                        directionsSteps.append(item);
                    });
                });
            }

            centers.forEach(center => {
                const iconType = center.type || 'school';
                const popup = document.createElement('div');
                const name = document.createElement('strong');
                const address = document.createElement('div');
                const status = document.createElement('div');
                const capacity = document.createElement('div');
                const directionsButton = document.createElement('button');

                name.textContent = center.name;
                address.textContent = center.address || '';
                status.textContent = `${@json(__('Status'))}: ${center.status}`;
                capacity.textContent = `${@json(__('Capacity'))}: ${center.current_occupancy} / ${center.capacity}`;
                directionsButton.type = 'button';
                directionsButton.className = 'directions-button';
                directionsButton.textContent = @json(__('Get directions from my location'));
                directionsButton.addEventListener('click', function () {
                    showDirections(center);
                });
                popup.append(name, address, status, capacity, directionsButton);

                L.marker([center.latitude, center.longitude], { icon: icons[iconType] }).addTo(map).bindPopup(popup);
            });

            document.querySelectorAll('.center-card').forEach(function (card) {
                card.addEventListener('click', function () {
                    showDirections({
                        latitude: card.dataset.lat,
                        longitude: card.dataset.lng,
                        name: card.dataset.name
                    });
                });
            });

            setTimeout(() => { map.invalidateSize(); }, 300);
        });
    </script>
@endpush