@extends('layouts.app')

@section('page-title', __('Evacuation Management'))

@section('content')
    <style>
        .layout { display: grid; grid-template-columns: 350px minmax(0, 1fr); gap: 20px; }
        .panel { background: white; padding: 24px; border-radius: 8px; border: 1px solid var(--border-color); }
        #admin-evac-map { height: 600px; width: 100%; border-radius: 8px; z-index: 1; border: 1px solid var(--border-color); }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 13px; font-weight: 700; color: var(--primary-blue); margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 14px; }
        .btn-submit { width: 100%; padding: 12px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; margin-top: 16px; }
        .validation-error { color: #B91C1C; font-size: 12px; margin-top: 6px; }
        @media (max-width: 800px) {
            .layout { grid-template-columns: 1fr; }
            #admin-evac-map { height: 450px; }
        }
    </style>

    <div class="layout">
        <!-- Left Panel: Form -->
        <div class="panel">
            <h2 style="font-size: 18px; margin-bottom: 20px; color: var(--primary-blue);">{{ __('Add Evacuation Center') }}</h2>
            
            @if(session('success'))
                <div style="background: #DEF7EC; color: #03543F; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-size: 13px;">
                    {{ __(session('success')) }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" style="background:#FEF2F2;color:#991B1B;padding:12px;border-radius:6px;margin-bottom:16px;font-size:13px;">
                    {{ __($errors->first()) }}
                </div>
            @endif

            <form action="{{ route('admin.evacuation.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">{{ __('Location Pin') }} *</label>
                    <div id="boundary-status" role="status" style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">{{ __('Click land inside Calapan City to place the pin.') }}</div>
                    <input type="text" id="coords-display" class="form-control" placeholder="{{ __('Click the map...') }}" readonly style="background: #F3F4F6; color: var(--accent-blue); font-weight: bold;">
                    <input type="hidden" name="latitude" id="lat" value="{{ old('latitude') }}" required>
                    <input type="hidden" name="longitude" id="lng" value="{{ old('longitude') }}" required>
                    @error('latitude')
                        <div class="validation-error">{{ __($message) }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('Facility Name') }} *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="{{ __('e.g., Bucayao Central School') }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="type" class="form-control" required>
                        <option value="school" @selected(old('type', 'school') === 'school')>{{ __('School') }}</option>
                        <option value="gymnasium" @selected(old('type') === 'gymnasium')>{{ __('Gymnasium / Basketball Court') }}</option>
                        <option value="barangay_hall" @selected(old('type') === 'barangay_hall')>{{ __('Barangay Hall') }}</option>
                        <option value="other" @selected(old('type') === 'other')>{{ __('Other Building') }}</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('Address') }}</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address') }}" placeholder="{{ __('e.g., Bucayao Central School') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('Max Capacity (People)') }} *</label>
                    <input type="number" name="capacity" class="form-control" value="{{ old('capacity') }}" min="1" max="65535" placeholder="{{ __('e.g., 500') }}" required>
                </div>

                <button type="submit" class="btn-submit">{{ __('Save & Publish to Citizens') }}</button>
            </form>
        </div>

        <!-- Right Panel: Map -->
        <div>
            <div id="admin-evac-map"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const map = L.map('admin-evac-map').setView([13.3800, 121.1900], 13);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            let marker = null;
            const boundaryStatus = document.getElementById('boundary-status');
            const latitudeInput = document.getElementById('lat');
            const longitudeInput = document.getElementById('lng');
            const coordinatesDisplay = document.getElementById('coords-display');

            function placePin(latlng) {
                latitudeInput.value = latlng.lat;
                longitudeInput.value = latlng.lng;
                coordinatesDisplay.value = `${latlng.lat.toFixed(5)}° N, ${latlng.lng.toFixed(5)}° E`;

                if (marker) {
                    map.removeLayer(marker);
                }

                marker = L.marker(latlng).addTo(map);
            }

            const existingCenters = @json($centers);
            existingCenters.forEach(function (center) {
                const popup = document.createElement('div');
                const name = document.createElement('strong');
                const address = document.createElement('div');
                name.textContent = center.name;
                address.textContent = center.address || '';
                popup.append(name, address);

                L.marker([center.latitude, center.longitude]).addTo(map).bindPopup(popup);
            });

            window.addCalapanBoundary(map).then(function (boundary) {
                boundaryStatus.textContent = @json(__('Click land inside Calapan City to place the pin.'));

                map.on('click', function (event) {
                    if (!window.isCalapanLand(event.latlng, boundary)) {
                        boundaryStatus.textContent = @json(__('Choose a land location inside Calapan City.'));
                        window.showSiteAlert(@json(__('Invalid location: evacuation centers must be on land inside Calapan City.')));

                        return;
                    }

                    placePin(event.latlng);
                    boundaryStatus.textContent = @json(__('Selected location is inside Calapan City.'));
                });

                const oldLatitude = Number(latitudeInput.value);
                const oldLongitude = Number(longitudeInput.value);

                if (
                    latitudeInput.value
                    && longitudeInput.value
                    && window.isCalapanLand(L.latLng(oldLatitude, oldLongitude), boundary)
                ) {
                    placePin(L.latLng(oldLatitude, oldLongitude));
                }
            }).catch(function (error) {
                console.error('Unable to load the Calapan evacuation boundary.', error);
                boundaryStatus.textContent = @json(__('Boundary unavailable; location selection is disabled.'));
            });

            setTimeout(function () {
                map.invalidateSize();
            }, 300);
        });
    </script>
@endpush