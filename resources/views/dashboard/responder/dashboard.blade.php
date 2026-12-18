@extends('layouts.app')

@section('page-title', __('Responder Dashboard'))

@section('content')
    <style>
        .responder-overview { display: grid; gap: 20px; }
        .overview-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .overview-heading h1 { color: var(--primary-blue); font-size: 24px; margin-bottom: 5px; }
        .overview-heading p { color: var(--text-muted); font-size: 14px; }
        .overview-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .overview-link { display: inline-flex; align-items: center; min-height: 40px; padding: 9px 14px; border: 1px solid var(--border-color); border-radius: 7px; color: var(--primary-blue); background: white; font-size: 13px; font-weight: 700; text-decoration: none; }
        .overview-link.primary { color: white; border-color: var(--accent-blue); background: var(--accent-blue); }
        .overview-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
        .overview-stat { padding: 18px; border: 1px solid var(--border-color); border-left: 4px solid var(--accent-blue); border-radius: 8px; background: white; }
        .overview-stat span { display: block; color: var(--text-muted); font-size: 11px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
        .overview-stat strong { display: block; margin-top: 7px; color: var(--primary-blue); font-size: 28px; }
        .overview-main { display: grid; grid-template-columns: minmax(280px, .75fr) minmax(0, 1.25fr); gap: 16px; align-items: stretch; }
        .overview-panel { min-width: 0; padding: 18px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
        .overview-panel h2 { margin-bottom: 12px; color: var(--primary-blue); font-size: 16px; }
        .overview-assignment { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid var(--border-color); font-size: 13px; }
        .overview-assignment-info { display: grid; gap: 5px; min-width: 0; }
        .overview-assignment-info a { color: var(--primary-blue); font-weight: 700; text-decoration: none; }
        .overview-assignment-info span { color: var(--text-muted); }
        .overview-link.report-action { flex: 0 0 auto; border-color: #059669; color: #065F46; background: #ECFDF5; white-space: nowrap; }
        .overview-empty { padding: 14px 0; color: var(--text-muted); font-size: 13px; }
        .overview-map { min-height: 520px; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: white; }
        #responder-overview-map { width: 100%; height: 100%; min-height: 500px; border-radius: 6px; }

        @media (max-width: 900px) {
            .overview-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .overview-main { grid-template-columns: minmax(0, 1fr); }
            .overview-map { min-height: 420px; }
            #responder-overview-map { min-height: 400px; }
        }

        @media (max-width: 560px) {
            .overview-heading { flex-direction: column; }
            .overview-actions { width: 100%; }
            .overview-link { flex: 1; justify-content: center; }
            .overview-assignment { align-items: flex-start; flex-direction: column; }
            .overview-stats { gap: 9px; }
            .overview-stat { padding: 13px; }
            .overview-stat strong { font-size: 24px; }
            .overview-panel { padding: 14px; }
            .overview-map { min-height: 340px; }
            #responder-overview-map { min-height: 320px; }
        }
    </style>

    @if (session('success') || session('error'))
        <div role="status" style="background:{{ session('error') ? '#FEF2F2' : '#DEF7EC' }};color:{{ session('error') ? '#991B1B' : '#03543F' }};padding:12px;border-radius:6px;margin-bottom:16px;">
            {{ __(session('success') ?? session('error')) }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" style="background:#FEF2F2;color:#991B1B;padding:12px;border-radius:6px;margin-bottom:16px;">
            {{ __($errors->first()) }}
        </div>
    @endif

    <main class="responder-overview">
        <header class="overview-heading">
            <div>
                <h1>{{ __('Responder Dashboard') }}</h1>
                <p>{{ __('Operational overview for incidents assigned to your response teams.') }}</p>
            </div>
            <nav class="overview-actions" aria-label="{{ __('Responder actions') }}">
                <a class="overview-link primary" href="{{ route('responder.assigned-incidents') }}">{{ __('Open assigned incidents') }}</a>
                <a class="overview-link" href="{{ route('responder.field-reports') }}">{{ __('Field reports') }}</a>
                <a class="overview-link" href="{{ route('responder.history') }}">{{ __('Operation history') }}</a>
            </nav>
        </header>

        <section class="overview-stats" aria-label="{{ __('Operational summary') }}">
            <article class="overview-stat">
                <span>{{ __('Active assignments') }}</span>
                <strong>{{ $activeCount }}</strong>
            </article>
            <article class="overview-stat" style="border-left-color:#DC2626;">
                <span>{{ __('High priority') }}</span>
                <strong>{{ $highCount }}</strong>
            </article>
            <article class="overview-stat" style="border-left-color:#F59E0B;">
                <span>{{ __('Moderate priority') }}</span>
                <strong>{{ $moderateCount }}</strong>
            </article>
            <article class="overview-stat" style="border-left-color:#10B981;">
                <span>{{ __('Low priority') }}</span>
                <strong>{{ $lowCount }}</strong>
            </article>
            <article class="overview-stat">
                <span>{{ __('Submitted field reports') }}</span>
                <strong>{{ $fieldReportCount }}</strong>
            </article>
        </section>

        <section class="overview-main">
            <article class="overview-panel">
                <h2>{{ __('Current assignments') }}</h2>
                @forelse ($assignedIncidents->take(5) as $incident)
                    <div class="overview-assignment">
                        <div class="overview-assignment-info">
                            <a href="{{ route('responder.assigned-incidents') }}#dispatch-{{ $incident->dispatch_id }}">AL-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} · {{ __($incident->hazard_name ?? 'Reported hazard') }}</a>
                            <span>{{ $incident->team_name }} · {{ __($incident->severity_name ?? 'Unknown') }}</span>
                        </div>
                        <a class="overview-link report-action" href="{{ route('responder.assigned-incidents') }}#dispatch-{{ $incident->dispatch_id }}">
                            {{ __('Submit field report') }}
                        </a>
                    </div>
                @empty
                    <p class="overview-empty">{{ __('No active assignments for your response teams.') }}</p>
                @endforelse
                @if ($activeCount > 5)
                    <a class="overview-link" href="{{ route('responder.assigned-incidents') }}">{{ __('View all assignments') }}</a>
                @endif
            </article>

            <div class="overview-map">
                <div id="responder-overview-map" role="img" aria-label="{{ __('Map of active published incidents') }}"></div>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    <script>
        const map = L.map('responder-overview-map').setView([13.411, 121.180], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        window.addCalapanBoundary(map).catch(function (error) {
            console.error('Unable to display the Calapan boundary.', error);
        });

        const mapIncidents = @json($mapIncidents);
        mapIncidents.forEach(function (incident) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const description = document.createElement('div');
            title.textContent = `AL-${String(incident.id).padStart(4, '0')}`;
            description.textContent = incident.description || '';
            popup.append(title, description);

            L.circleMarker([incident.latitude, incident.longitude], {
                radius: 8,
                fillColor: incident.severity_color || '#1D4ED8',
                color: '#FFFFFF',
                weight: 2,
                fillOpacity: 0.85
            }).addTo(map).bindPopup(popup);
        });

        const operationalHazards = @json($operationalHazards);
        operationalHazards.forEach(function (pin) {
            const popup = document.createElement('div');
            const title = document.createElement('strong');
            const severity = document.createElement('div');
            const description = document.createElement('div');
            title.textContent = `${@json(__('Pinned hazard'))}: ${pin.title}`;
            severity.textContent = pin.severity_name || @json(__('Unknown severity'));
            description.textContent = pin.description || '';
            popup.append(title, severity, description);

            L.circleMarker([pin.latitude, pin.longitude], {
                radius: 11,
                fillColor: pin.severity_color || '#64748B',
                color: '#FFFFFF',
                weight: 3,
                fillOpacity: 1
            }).addTo(map).bindPopup(popup);
        });

        setTimeout(() => { map.invalidateSize(); }, 500);
    </script>
@endpush
