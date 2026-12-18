@extends('layouts.app')

@section('page-title', __('Submit a Flood or Hazard Report'))

@section('content')
    <style>
        .form-card { background: white; padding: 24px; border-radius: 12px; max-width: 600px; margin: 0 auto; border: 1px solid var(--border-color); }
        .safety-banner { background: #FEF3C7; border: 1px solid #FDE68A; border-radius: 10px; padding: 12px 16px; display: flex; align-items: flex-start; gap: 10px; color: #B45309; font-size: 13px; font-weight: 500; margin-bottom: 20px; }
        .form-label { font-size: 14px; font-weight: 700; color: var(--primary-blue); margin-bottom: 8px; display: block; }
        .form-control { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: 'Inter', sans-serif; font-size: 14px; background: white; color: var(--text-dark); }

        /* Step Indicator */
        .step-indicator { display: flex; justify-content: center; gap: 40px; margin-bottom: 24px; }
        .step-dot { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--text-muted); }
        .step-dot.active { color: var(--accent-blue); }
        .step-number { width: 28px; height: 28px; border-radius: 50%; background: #E5E7EB; display: flex; align-items: center; justify-content: center; font-size: 13px; }
        .step-dot.active .step-number { background: var(--accent-blue); color: white; }

        /* Danger Level Cards */
        .depth-grid { display: flex; flex-direction: column; gap: 10px; }
        .depth-option { border: 1.5px solid var(--border-color); background: white; border-radius: 10px; padding: 12px 16px; text-align: left; display: flex; justify-content: space-between; align-items: center; cursor: pointer; transition: all 0.2s; }
        .depth-option.selected-low { border-color: #10B981; background: #F0FDF4; }
        .depth-option.selected-mod { border-color: #F59E0B; background: #FFFBEB; }
        .depth-option.selected-high { border-color: #EF4444; background: #FEF2F2; }
        .depth-option.selected-critical { border-color: #7F1D1D; background: #FEF2F2; }
        .depth-name { font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
        .depth-desc { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
        .field-error { color: #B91C1C; font-size: 12px; font-weight: 600; margin-top: 6px; }

        /* Survey Questions */
        .survey-group { background: #F8FAFC; padding: 16px; border-radius: 8px; margin-bottom: 12px; border-left: 3px solid var(--accent-blue); }
        .survey-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; }
        .survey-group select { width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; }

        /* Map & Photo */
        .map-container { background: #F8FAFC; border: 1px solid var(--border-color); border-radius: 10px; padding: 10px; margin-bottom: 10px; }
        #report-map { height: 250px; width: 100%; border-radius: 8px; z-index: 1; }
        .map-instruction { font-size: 11px; color: var(--accent-blue); font-weight: 600; text-align: right; display: block; margin-bottom: 8px; }
        .gps-btn { padding: 8px 16px; border-radius: 8px; border: 1px solid var(--accent-blue); background: #EEF4FF; color: var(--accent-blue); font-size: 12px; font-weight: 700; cursor: pointer; }
        .photo-dropzone { width: 100%; border: 1.5px dashed #CBD5E1; background: #F8FAFC; border-radius: 10px; padding: 20px; text-align: center; cursor: pointer; color: var(--text-dark); font: inherit; }
        .photo-dropzone:hover { background: #F1F5F9; }
        .photo-text { font-size: 13px; font-weight: 700; color: var(--accent-blue); }
        .photo-sub { font-size: 11px; color: var(--text-muted); margin-top: 4px; }

        /* Buttons */
        .btn-nav { display: flex; justify-content: space-between; margin-top: 24px; }
        .btn-next { background: var(--accent-blue); color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-back { background: white; color: var(--accent-blue); padding: 12px 24px; border: 1px solid var(--accent-blue); border-radius: 8px; font-weight: 700; cursor: pointer; }
    </style>

    <div class="form-card">
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step-dot active" id="dot-1"><span class="step-number">1</span> {{ __('Hazard Info') }}</div>
            <div class="step-dot" id="dot-2"><span class="step-number">2</span> {{ __('Location & Evidence') }}</div>
        </div>

        <form id="report-form" action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" onsubmit="return validateForm(event)">
            @csrf

            <!-- STEP 1 -->
            <div id="step-1">
                <!-- Reporter Identity -->
                <fieldset style="border:1px solid var(--border-color); border-radius:8px; margin-bottom:20px; padding:14px;">
                    <legend class="form-label" style="padding:0 6px;">{{ __('Reporter Identity') }}</legend>
                    <label style="display:block; margin-bottom:8px;">
                        <input type="radio" name="identity_type" value="guest" @checked(old('identity_type', 'guest') === 'guest') onchange="toggleReporterIdentity()"> {{ __('Guest / Non-Resident') }}
                    </label>
                    <label style="display:block; margin-bottom:12px;">
                        <input type="radio" name="identity_type" value="verified_resident" @checked(old('identity_type') === 'verified_resident') onchange="toggleReporterIdentity()"> {{ __('Verified Resident') }}
                    </label>
                    <div id="reporter-details">
                        <label class="form-label">{{ __('Full Name') }}</label>
                        <input class="form-control" name="reporter_name" value="{{ old('reporter_name') }}">
                        <label class="form-label" style="margin-top:12px;">{{ __('Contact Number') }}</label>
                        <input class="form-control" name="reporter_phone" type="tel" value="{{ old('reporter_phone') }}">
                    </div>
                </fieldset>

                <!-- Hazard Type -->
                <div style="margin-bottom: 20px;">
                    <label class="form-label">{{ __('Hazard Type') }} *</label>
                    <select name="hazard_type_id" id="hazard-select" class="form-control" required>
                        <option value="">{{ __('Select Hazard...') }}</option>
                        @foreach($hazardTypes as $type)
                            <option value="{{ $type->id }}" data-hazard-code="{{ $type->code }}"
                                @selected((string) old('hazard_type_id') === (string) $type->id)>{{ app()->isLocale('fil') ? ($type->name_fil ?: $type->name_en) : $type->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Observed Hazard Condition -->
                <div style="margin-bottom: 20px;">
                    <label class="form-label" id="condition-heading">{{ __('Observed Hazard Condition') }} *</label>
                    <div class="depth-grid" id="danger-level-group">
                        <button type="button" class="depth-option" data-severity="1" aria-pressed="false">
                            <div><div class="depth-name">{{ __('Low') }}</div><div class="depth-desc">{{ __('Limited impact; no immediate danger') }}</div></div>
                        </button>
                        <button type="button" class="depth-option" data-severity="2" aria-pressed="false">
                            <div><div class="depth-name">{{ __('Moderate') }}</div><div class="depth-desc">{{ __('Noticeable impact; caution required') }}</div></div>
                        </button>
                        <button type="button" class="depth-option" data-severity="3" aria-pressed="false">
                            <div><div class="depth-name">{{ __('High') }}</div><div class="depth-desc">{{ __('Serious danger; urgent response may be needed') }}</div></div>
                        </button>
                        <button type="button" class="depth-option" data-severity="4" aria-pressed="false">
                            <div><div class="depth-name">{{ __('Critical') }}</div><div class="depth-desc">{{ __('Immediate threat to life; emergency help needed') }}</div></div>
                        </button>
                    </div>
                    <input type="hidden" name="hazard_condition" id="selected-hazard-condition" value="{{ old('hazard_condition') }}">
                    <div class="field-error" id="condition-error" role="alert" hidden>{{ __('Select the observed hazard condition.') }}</div>
                </div>

                <!-- Description -->
                <div style="margin-bottom: 20px;">
                    <label class="form-label">{{ __('Description') }} *</label>
                    <textarea name="description" class="form-control" rows="3" required placeholder="{{ __('Describe what you see...') }}"></textarea>
                </div>

                <div role="note" style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;color:#1E3A8A;font-size:12px;line-height:1.55;margin-bottom:12px;padding:12px 14px;">
                    <strong>{{ __('How ALERTA scores this assessment') }}</strong>
                    <div>{{ __('Observed condition contributes 0, 2, 4 or 6 points; affected people contribute 0 points for none, 1 for 1–4, 2 for 5–9, and 3 for 10 or more. Trapped people add 5 points and make the result Critical; evacuation adds 2 points; medical assistance adds 3 points. Totals: 0–2 Low, 3–5 Moderate, 6–9 High, 10 or more Critical. Staff verify the recommendation before approval and dispatch.') }}</div>
                </div>

                <!-- Conditional Survey -->
                <div class="survey-group">
                    <label for="affected-individuals">{{ __('How many people are affected?') }}</label>
                    <input class="form-control" id="affected-individuals" name="affected_individuals" type="number" min="0" max="99999" inputmode="numeric" value="{{ old('affected_individuals', 0) }}" required>
                </div>
                <div class="survey-group">
                    <label for="trapped">{{ __('Is anyone trapped or stranded?') }}</label>
                    <select id="trapped" name="trapped" required>
                        <option value="no" @selected(old('trapped', 'no') === 'no')>{{ __('No') }}</option>
                        <option value="yes" @selected(old('trapped') === 'yes')>{{ __('Yes') }}</option>
                    </select>
                </div>
                <div class="survey-group">
                    <label for="evacuation">{{ __('Is evacuation needed?') }}</label>
                    <select id="evacuation" name="evacuation" required>
                        <option value="no" @selected(old('evacuation', 'no') === 'no')>{{ __('No') }}</option>
                        <option value="yes" @selected(old('evacuation') === 'yes')>{{ __('Yes') }}</option>
                    </select>
                </div>
                <div class="survey-group">
                    <label for="medical">{{ __('Is medical assistance required?') }}</label>
                    <select id="medical" name="medical" required>
                        <option value="no" @selected(old('medical', 'no') === 'no')>{{ __('No') }}</option>
                        <option value="yes" @selected(old('medical') === 'yes')>{{ __('Yes') }}</option>
                    </select>
                </div>

                <div class="btn-nav">
                    <div></div>
                    <button type="button" class="btn-next" onclick="goToStep(2)">{{ __('Next') }}</button>
                </div>
            </div>

            <!-- STEP 2 -->
            <div id="step-2" style="display: none;">
                <!-- Map -->
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <label class="form-label" style="margin-bottom: 0;">{{ __('Pin Location on Map') }} *</label>
                        <span class="map-instruction">{{ __('Tap land inside Calapan') }}</span>
                    </div>
                    <div class="map-container">
                        <div id="report-map" tabindex="0" aria-label="{{ __('Select the incident location on the map') }}"></div>
                        <div style="font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 8px;">
                            {{ __('Pin') }}: <span id="coords-display" style="color: var(--primary-blue); font-weight: 700;">{{ __('Tap land inside Calapan') }}</span>
                        </div>
                        <div class="field-error" id="location-error" role="alert" hidden>{{ __('Select a location on the map or use GPS.') }}</div>
                    </div>
                    <input type="hidden" name="latitude" id="lat">
                    <input type="hidden" name="longitude" id="lng">
                    <input type="hidden" name="location_method" id="location-method" value="manual_pin">
                </div>

                <div style="margin-bottom: 20px;">
                    <label class="form-label">{{ __('Nearest Landmark') }} *</label>
                    <input type="text" name="landmark" class="form-control" required placeholder="{{ __('Enter a nearby landmark...') }}">
                    <button type="button" class="gps-btn" style="margin-top: 10px;" onclick="getGPS(this)">{{ __('Use Current GPS') }}</button>
                </div>


                <!-- Photo Evidence -->
                <div style="margin-bottom: 20px;">
                    <label class="form-label">{{ __('Photo Evidence') }} *</label>
                    <input type="file" name="photo" id="photo-input" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-error" style="display: none;" onchange="updatePhotoName(this)">
                    <button type="button" class="photo-dropzone" onclick="document.getElementById('photo-input').click()">
                        <div class="photo-text">{{ __('+ Attach Field Photo Proof') }}</div>
                        <div class="photo-sub">{{ __('JPG or PNG • Required') }}</div>
                    </button>
                    <div id="photo-name" style="font-size: 12px; color: #10B981; font-weight: 600; margin-top: 8px; display: none;"></div>
                    <div class="field-error" id="photo-error" role="alert" hidden>{{ __('Attach a field photo to submit the report.') }}</div>
                </div>

                <div class="btn-nav">
                    <button type="button" class="btn-back" onclick="goToStep(1)">← {{ __('Back') }}</button>
                    <button type="submit" class="btn-next" style="background: #10B981;">{{ __('Submit Report') }}</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        const reportForm = document.getElementById('report-form');
        const stepOne = document.getElementById('step-1');
        const stepTwo = document.getElementById('step-2');
        const hazardSelect = document.getElementById('hazard-select');
        const conditionHeading = document.getElementById('condition-heading');
        const conditionInput = document.getElementById('selected-hazard-condition');
        const conditionError = document.getElementById('condition-error');
        const conditionOptions = document.querySelectorAll('.depth-option');
        const locationError = document.getElementById('location-error');
        const photoInput = document.getElementById('photo-input');
        const photoError = document.getElementById('photo-error');
        let reportMap = null;
        let reportMarker = null;

        const calapanPolygon = [
                    [121.1581177, 13.2976989], [121.2240826, 13.2974538], [121.2680172, 13.3650301],
                    [121.2573606, 13.3681294], [121.2485904, 13.3777953], [121.2393973, 13.3893294],
                    [121.2347915, 13.4010593], [121.2120963, 13.4151894], [121.2053358, 13.4245912],
                    [121.1995601, 13.4364335], [121.1918159, 13.4231947], [121.1814363, 13.4159355],
                    [121.1637705, 13.4154436], [121.1576517, 13.4152685], [121.1566742, 13.4116209],
                    [121.1520766, 13.4098502], [121.1466799, 13.4095156], [121.1313787, 13.4106147],
                    [121.1219394, 13.3007684], [121.1584713, 13.2976383], [121.1581177, 13.2976989]
        ];

        const hazardConditionDescriptions = {
            flood: [
                @json(__('Shallow water; roads and walkways remain passable.')),
                @json(__('Water is rising or obstructing some roads; use caution.')),
                @json(__('Deep or fast-moving water makes the area dangerous.')),
                @json(__('Life-threatening flooding; evacuate and request emergency help.')),
            ],
            river_overflow: [
                @json(__('River is high but remains within its banks.')),
                @json(__('Water is nearing or beginning to overflow the banks.')),
                @json(__('River has overflowed and threatens nearby roads or homes.')),
                @json(__('Rapid or widespread overflow threatens lives; evacuate now.')),
            ],
            landslide: [
                @json(__('Small soil movement with no nearby structures affected.')),
                @json(__('Slope movement or debris is affecting a small area or path.')),
                @json(__('Active slope movement threatens roads, homes, or people.')),
                @json(__('Major or ongoing collapse presents an immediate threat to life.')),
            ],
            fallen_tree: [
                @json(__('Small branches or debris; access remains mostly clear.')),
                @json(__('A tree or large branches partially block a road or path.')),
                @json(__('A fallen tree blocks access or is near power lines or structures.')),
                @json(__('People are trapped or there is an immediate electrical or injury risk.')),
            ],
            other: [
                @json(__('Limited impact; no immediate danger to people.')),
                @json(__('The hazard is affecting access or requires caution.')),
                @json(__('Serious danger is present; urgent response may be needed.')),
                @json(__('Immediate threat to life; request emergency help.')),
            ],
        };

        function selectedHazardCode() {
            return hazardSelect.selectedOptions[0]?.dataset.hazardCode || 'other';
        }

        function updateHazardConditionGuidance() {
            const selectedOption = hazardSelect.selectedOptions[0];
            const hazardName = selectedOption?.value ? selectedOption.textContent.trim() : null;
            const descriptions = hazardConditionDescriptions[selectedHazardCode()] || hazardConditionDescriptions.other;

            const headingTemplate = @json(__('What best describes the :hazard condition?', ['hazard' => '__HAZARD__']));
            conditionHeading.textContent = hazardName
                ? `${headingTemplate.replace('__HAZARD__', hazardName)} *`
                : `${@json(__('Observed Hazard Condition'))} *`;
            conditionOptions.forEach(function (option, index) {
                option.querySelector('.depth-desc').textContent = descriptions[index];
            });
        }

        function selectHazardCondition(option) {
            conditionInput.value = option.dataset.severity;
            conditionError.hidden = true;
            conditionOptions.forEach(function (severityOption) {
                severityOption.classList.remove('selected-low', 'selected-mod', 'selected-high', 'selected-critical');
                severityOption.setAttribute('aria-pressed', String(severityOption === option));
            });

            const classes = ['selected-low', 'selected-mod', 'selected-high', 'selected-critical'];
            option.classList.add(classes[Number(option.dataset.severity) - 1]);
        }

        function initializeReportMap() {
            if (reportMap) {
                reportMap.invalidateSize();

                return true;
            }

            if (typeof L === 'undefined') {
                window.showSiteAlert(@json(__('The map could not be loaded. Please refresh the page and try again.')));

                return false;
            }

            reportMap = L.map('report-map').setView([13.3800, 121.1900], 13);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(reportMap);
            L.polygon(calapanPolygon.map(function (coordinate) {
                return [coordinate[1], coordinate[0]];
            }), { color: '#10B981', weight: 3, fillOpacity: 0.04 }).addTo(reportMap);

            reportMap.on('click', function (event) {
                setReportLocation(event.latlng.lat, event.latlng.lng, 'manual_pin');
            });

            window.setTimeout(function () {
                reportMap.invalidateSize();
            }, 100);

            return true;
        }

        function isPointInCalapan(latitude, longitude) {
            let inside = false;

            for (let index = 0, previousIndex = calapanPolygon.length - 1; index < calapanPolygon.length; previousIndex = index++) {
                const [currentLongitude, currentLatitude] = calapanPolygon[index];
                const [previousLongitude, previousLatitude] = calapanPolygon[previousIndex];
                const intersects = ((currentLatitude > latitude) !== (previousLatitude > latitude))
                    && (longitude < ((previousLongitude - currentLongitude) * (latitude - currentLatitude))
                        / (previousLatitude - currentLatitude) + currentLongitude);

                if (intersects) {
                    inside = !inside;
                }
            }

            return inside;
        }

        function setReportLocation(latitude, longitude, method) {
            if (!isPointInCalapan(latitude, longitude)) {
                locationError.hidden = false;
                window.showSiteAlert(@json(__('Choose a location on land inside Calapan City limits. Ocean and neighboring towns are not allowed.')));

                return false;
            }

            document.getElementById('lat').value = latitude;
            document.getElementById('lng').value = longitude;
            document.getElementById('location-method').value = method;
            document.getElementById('coords-display').textContent = `${latitude.toFixed(5)}° N, ${longitude.toFixed(5)}° E`;
            locationError.hidden = true;

            if (reportMarker) {
                reportMap.removeLayer(reportMarker);
            }

            reportMarker = L.marker([latitude, longitude]).addTo(reportMap);

            return true;
        }

        function validateFirstStep() {
            if (!hazardSelect.reportValidity()) {
                return false;
            }

            const identityType = reportForm.querySelector('input[name="identity_type"]:checked')?.value || 'guest';
            const reporterName = reportForm.elements.reporter_name;
            const reporterPhone = reportForm.elements.reporter_phone;
            reporterName.required = identityType === 'verified_resident';
            reporterPhone.required = identityType === 'verified_resident';

            if (identityType === 'verified_resident' && (!reporterName.reportValidity() || !reporterPhone.reportValidity())) {
                return false;
            }

            if (!conditionInput.value) {
                conditionError.hidden = false;
                conditionOptions[0].focus();

                return false;
            }

            conditionError.hidden = true;

            return reportForm.elements.description.reportValidity();
        }

        window.goToStep = function (step) {
            if (step === 2 && !validateFirstStep()) {
                return;
            }

            if (step === 2 && !initializeReportMap()) {
                return;
            }

            stepOne.style.display = step === 1 ? 'block' : 'none';
            stepTwo.style.display = step === 2 ? 'block' : 'none';
            document.getElementById('dot-1').classList.toggle('active', step === 1);
            document.getElementById('dot-2').classList.toggle('active', step === 2);

            if (step === 2) {
                reportMap.invalidateSize();
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        window.toggleReporterIdentity = function () {
            const isVerifiedResident = reportForm.querySelector('input[name="identity_type"]:checked')?.value === 'verified_resident';
            reportForm.elements.reporter_name.required = isVerifiedResident;
            reportForm.elements.reporter_phone.required = isVerifiedResident;
        };

        window.getGPS = function (button) {
            if (!navigator.geolocation) {
                window.showSiteAlert(@json(__('Your browser does not support location services. Pin the location on the map instead.')));

                return;
            }

            button.disabled = true;
            button.textContent = @json(__('Finding location...'));
            navigator.geolocation.getCurrentPosition(function (position) {
                button.disabled = false;
                button.textContent = @json(__('Use Current GPS'));

                const { latitude, longitude } = position.coords;

                if (setReportLocation(latitude, longitude, 'gps')) {
                    reportMap.setView([latitude, longitude], 16);
                }
            }, function () {
                button.disabled = false;
                button.textContent = @json(__('Use Current GPS'));
                window.showSiteAlert(@json(__('We could not get your location. Check your browser location permission or pin it on the map.')));
            }, { enableHighAccuracy: true, timeout: 10000 });
        };

        window.updatePhotoName = function (input) {
            const photoName = document.getElementById('photo-name');
            const photoText = document.querySelector('.photo-text');

            if (input.files.length > 0) {
                photoName.textContent = input.files[0].name;
                photoName.style.display = 'block';
                photoError.hidden = true;
                photoText.textContent = @json(__('Photo attached'));
            } else {
                photoName.style.display = 'none';
                photoText.textContent = @json(__('+ Attach Field Photo Proof'));
            }
        };

        window.validateForm = function (event) {
            if (!validateFirstStep()) {
                event.preventDefault();
                window.goToStep(1);

                return false;
            }

            if (!document.getElementById('lat').value || !document.getElementById('lng').value) {
                event.preventDefault();
                locationError.hidden = false;
                document.getElementById('report-map').focus();

                return false;
            }

            if (photoInput.files.length === 0) {
                event.preventDefault();
                photoError.hidden = false;
                document.querySelector('.photo-dropzone').focus();

                return false;
            }

            return true;
        };

        hazardSelect.addEventListener('change', updateHazardConditionGuidance);
        conditionOptions.forEach(function (option) {
            option.addEventListener('click', function () {
                selectHazardCondition(option);
            });
        });

        updateHazardConditionGuidance();
        const previousCondition = Array.from(conditionOptions).find(function (option) {
            return option.dataset.severity === conditionInput.value;
        });
        if (previousCondition) {
            selectHazardCondition(previousCondition);
        }
        window.toggleReporterIdentity();
    </script>
@endpush