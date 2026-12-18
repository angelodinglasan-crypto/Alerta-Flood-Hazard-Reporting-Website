@extends('layouts.app')

@section('page-title', __('Report Details'))

@section('content')
    <style>
        .detail-header{align-items:flex-start;display:flex;justify-content:space-between;gap:16px;margin-bottom:16px}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.detail-card{background:white;border:1px solid var(--border-color);border-radius:8px;padding:16px}.detail-card h2{font-size:15px;color:var(--primary-blue);margin-bottom:12px}.detail-list{display:grid;gap:8px;font-size:13px}.detail-list strong{display:inline-block;min-width:150px}.evidence-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.evidence-grid img{width:100%;height:180px;object-fit:cover;border-radius:6px;border:1px solid var(--border-color)}.decision-form{display:grid;gap:10px}.decision-form select,.decision-form textarea{width:100%;border:1px solid var(--border-color);border-radius:6px;padding:9px}.decision-actions{display:flex;gap:8px}.btn{border:1px solid var(--border-color);border-radius:6px;padding:9px 14px;background:white;color:var(--primary-blue);font-weight:700;text-decoration:none;cursor:pointer}.btn.approve{background:#DCFCE7;color:#166534;border-color:#86EFAC}.btn.reject{background:#FEE2E2;color:#991B1B;border-color:#FCA5A5}.back-to-management{align-items:center;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:8px;color:#1E3A8A;display:inline-flex;font-size:13px;font-weight:700;gap:8px;padding:10px 13px;text-decoration:none;box-shadow:0 1px 2px rgba(15,23,42,.04);transition:background .15s,border-color .15s,box-shadow .15s}.back-to-management svg{flex:none}.back-to-management:hover{background:#EFF6FF;border-color:#93C5FD;box-shadow:0 2px 6px rgba(30,58,138,.10)}@media(max-width:800px){.detail-grid{grid-template-columns:1fr}.evidence-grid{grid-template-columns:1fr}.detail-header{flex-direction:column}.back-to-management{justify-content:center;width:100%}}
    </style>

    <div class="detail-header">
        <div><h1 style="color:var(--primary-blue)">AL-{{ str_pad($report->id,4,'0',STR_PAD_LEFT) }}</h1><p style="color:var(--text-muted);font-size:13px">{{ __('Incident Report Details') }}</p></div>
        <a class="back-to-management" href="{{ route('review.index') }}" aria-label="{{ __('Back to Report Management') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 12H5"></path>
                <path d="m12 19-7-7 7-7"></path>
            </svg>
            <span>{{ __('Back to Report Management') }}</span>
        </a>
    </div>

    @if(session('success'))<div style="background:#DEF7EC;color:#03543F;padding:14px;border-radius:6px;margin-bottom:14px;" role="status">{{ __(session('success')) }}</div>@endif
    @if(session('error'))<div style="background:#FEE2E2;color:#991B1B;padding:14px;border-radius:6px;margin-bottom:14px;" role="alert">{{ __(session('error')) }}</div>@endif
    @if($errors->any())<div style="background:#FEE2E2;color:#991B1B;padding:14px;border-radius:6px;margin-bottom:14px;">{{ __('Please complete the required decision fields.') }}</div>@endif

    <div class="detail-grid">
        <section class="detail-card"><h2>{{ __('Reporter Information') }}</h2><div class="detail-list">
            <div><strong>{{ __('Full Name') }}:</strong>{{ $report->reporter_name ?: $report->reporter?->name ?: __('Not provided') }}</div>
            <div><strong>{{ __('Contact') }}:</strong>{{ $report->reporter_phone ?: $report->reporter?->phone ?: __('Not provided') }}</div>
            <div><strong>{{ __('Address') }}:</strong>{{ $report->reporter?->address ?: __('Not provided') }}</div>
            <div><strong>{{ __('Barangay') }}:</strong>{{ $report->reporter?->barangay ?: __('Barangay Bucayao') }}</div>
            <div><strong>{{ __('Reporter Type') }}:</strong>{{ __(ucwords(str_replace('_',' ', $report->reporter_identity))) }}</div>
        </div></section>

        <section class="detail-card"><h2>{{ __('Hazard Information') }}</h2><div class="detail-list">
            <div><strong>{{ __('Hazard Type') }}:</strong>{{ $report->hazardType?->name_en ?: __('Unknown') }}</div>
            <div><strong>{{ __('Reported condition level') }}:</strong>{{ $report->submittedSeverity?->name_en ?: __('N/A') }}</div>
            <div><strong>{{ __('Description') }}:</strong>{{ $report->description }}</div>
            @php($surveyResponses = is_array($report->survey_responses) ? $report->survey_responses : [])
            <div><strong>{{ __('Assessment score') }}:</strong>{{ data_get($surveyResponses, 'assessment.score', __('Not available')) }}</div>
            <div><strong>{{ __('Affected Individuals') }}:</strong>{{ $surveyResponses['affected_individuals'] ?? $surveyResponses['people_affected'] ?? __('Not available') }}</div>
            <div><strong>{{ __('Is anyone trapped or stranded?') }}:</strong>{{ ($surveyResponses['trapped'] ?? null) === 'yes' ? __('Yes') : (($surveyResponses['trapped'] ?? null) === 'no' ? __('No') : __('Not available')) }}</div>
            <div><strong>{{ __('Is evacuation needed?') }}:</strong>{{ ($surveyResponses['evacuation'] ?? null) === 'yes' ? __('Yes') : (($surveyResponses['evacuation'] ?? null) === 'no' ? __('No') : __('Not available')) }}</div>
            <div><strong>{{ __('Is medical assistance required?') }}:</strong>{{ ($surveyResponses['medical'] ?? null) === 'yes' ? __('Yes') : (($surveyResponses['medical'] ?? null) === 'no' ? __('No') : __('Not available')) }}</div>
        </div></section>

        <section class="detail-card"><h2>{{ __('Evidence') }}</h2><div class="evidence-grid">
            @forelse($report->photos as $photo)<a href="{{ route('review.photos.show', [$report->id,$photo->id]) }}" target="_blank" rel="noopener"><img src="{{ route('review.photos.show', [$report->id,$photo->id]) }}" alt="{{ __('Evidence') }}"></a>@empty<p style="color:var(--text-muted)">{{ __('No evidence attached.') }}</p>@endforelse
        </div></section>

        <section class="detail-card"><h2>{{ __('Location Information') }}</h2><div class="detail-list">
            <div><strong>{{ __('Barangay') }}:</strong>{{ $report->reporter?->barangay ?: __('Barangay Bucayao') }}</div>
            <div><strong>{{ __('GPS Coordinates') }}:</strong>{{ $report->latitude }}, {{ $report->longitude }}</div>
            <div><strong>{{ __('Map Pin') }}:</strong>{{ $report->landmark ?: __('No landmark') }}</div>
        </div></section>

        <section class="detail-card"><h2>{{ __('Submission Information') }}</h2><div class="detail-list">
            <div><strong>{{ __('Report ID') }}:</strong>AL-{{ str_pad($report->id,4,'0',STR_PAD_LEFT) }}</div>
            <div><strong>{{ __('Date') }}:</strong>{{ $report->reported_at?->format('M d, Y') }}</div>
            <div><strong>{{ __('Time') }}:</strong>{{ $report->reported_at?->format('h:i A') }}</div>
            <div><strong>{{ __('Current Status') }}:</strong>{{ $report->trashed() ? __('Archived') : ucfirst(str_replace('_',' ', $report->publish_state)) }}</div>
            <div><strong>{{ __('Assigned Team') }}:</strong>{{ $dispatch->team_name ?? __('Unassigned') }}</div>
            @if($dispatch)
                <div><strong>{{ __('Team Leader') }}:</strong>{{ $dispatch->team_leader_name ?: __('Not available') }}</div>
                <div><strong>{{ __('Assignment Date') }}:</strong>{{ \Carbon\Carbon::parse($dispatch->assigned_at)->format('M d, Y h:i A') }}</div>
            @endif
        </div></section>

        <section class="detail-card"><h2>{{ __('Responder Field Reports') }}</h2>
            @forelse($fieldReports as $fieldReport)
                <div class="detail-list" style="border-top:1px solid var(--border-color);padding-top:10px;margin-top:10px;">
                    <div><strong>{{ __('Responder') }}:</strong>{{ $fieldReport->responder_name ?: __('Unknown') }}</div>
                    <div><strong>{{ __('Team') }}:</strong>{{ $fieldReport->team_name ?: __('Unknown') }}</div>
                    <div><strong>{{ __('Actual Conditions') }}:</strong>{{ $fieldReport->actual_conditions }}</div>
                    <div><strong>{{ __('Confirmed Hazard') }}:</strong>{{ $fieldReport->confirmed_hazard_name ?: __('Unknown') }}</div>
                    <div><strong>{{ __('Verified Severity') }}:</strong>{{ $fieldReport->verified_severity_name ?: __('Unknown') }}</div>
                    <div><strong>{{ __('Affected Individuals') }}:</strong>{{ $fieldReport->affected_individuals }}</div>
                    <div><strong>{{ __('Evacuation Required') }}:</strong>{{ $fieldReport->evacuation_required ? __('Yes') : __('No') }}</div>
                    <div><strong>{{ __('Medical Assistance') }}:</strong>{{ $fieldReport->medical_assistance_required ? __('Required') : __('Not required') }}</div>
                    @if(filled($fieldReport->other_observations))<div><strong>{{ __('Other Observations') }}:</strong>{{ $fieldReport->other_observations }}</div>@endif
                    <div><strong>{{ __('Operation Status') }}:</strong>{{ __(ucfirst($fieldReport->operation_status)) }}</div>
                    <div><strong>{{ __('Submitted') }}:</strong>{{ \Carbon\Carbon::parse($fieldReport->created_at)->format('M d, Y h:i A') }}</div>
                    @php($fieldPhotos = $fieldPhotosByReport->get($fieldReport->id, collect()))
                    @if($fieldPhotos->isNotEmpty())
                        <div><strong>{{ __('Additional Evidence') }}:</strong>
                            @foreach($fieldPhotos as $fieldPhoto)
                                <a href="{{ route('review.field-reports.photos.show',[$fieldReport->id,$fieldPhoto->id]) }}" target="_blank" rel="noopener">{{ __('View evidence') }} {{ $loop->iteration }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p style="color:var(--text-muted);font-size:13px;">{{ __('No responder field reports have been submitted.') }}</p>
            @endforelse
        </section>

        <section class="detail-card"><h2>{{ __('Administrative Validation') }}</h2>
            @if($report->publish_state === 'pending_review' && ! $report->trashed())
                <form class="decision-form" method="POST" action="{{ route('review.approve',$report->id) }}">
                    @csrf
                    <label><strong>{{ __('Recommended danger level') }}:</strong> {{ $report->recommendedDangerLevel?->name_en ?: __('N/A') }}</label>
                    <label for="danger-level">{{ __('Confirm or adjust danger level') }}</label>
                    <select id="danger-level" name="danger_level_id" required>@foreach($severities as $severity)<option value="{{ $severity->id }}" @selected((int)($report->danger_level_id ?? $report->recommended_danger_level_id) === (int)$severity->id)>{{ $severity->name_en }}</option>@endforeach</select>
                    <label for="approve-reason">{{ __('Reason for decision') }}</label>
                    <textarea id="approve-reason" name="decision_reason" rows="3" required maxlength="1000" placeholder="{{ __('Explain verification decision') }}"></textarea>
                    <div class="decision-actions"><button class="btn approve" type="submit">{{ __('Approve Report') }}</button></div>
                </form>
                <form class="decision-form" method="POST" action="{{ route('review.reject',$report->id) }}" style="margin-top:10px;">
                    @csrf
                    <label for="reject-reason">{{ __('Rejection reason') }}</label>
                    <textarea id="reject-reason" name="rejection_reason" rows="3" required maxlength="1000" placeholder="{{ __('Preserve the reason for rejection') }}"></textarea>
                    <div class="decision-actions"><button class="btn reject" type="submit" data-site-confirm="{{ __('Reject this report?') }}" data-site-confirm-title="{{ __('Reject report') }}" data-site-confirm-button="{{ __('Reject') }}" data-site-confirm-danger="true">{{ __('Reject Report') }}</button></div>
                </form>
            @else
                <div class="detail-list">
                    <div><strong>{{ __('Decision') }}:</strong>{{ $report->publish_state === 'published' ? __('Approved') : ($report->trashed() ? __('Archived') : __('Rejected')) }}</div>
                    @if(filled($report->rejection_reason))<div><strong>{{ __('Rejection Reason') }}:</strong>{{ $report->rejection_reason }}</div>@endif
                    @if(filled($report->decision_reason))<div><strong>{{ __('Decision Reason') }}:</strong>{{ $report->decision_reason }}</div>@endif
                    <div><strong>{{ __('Adjusted Danger Level') }}:</strong>{{ $report->dangerLevel?->name_en ?: __('N/A') }}</div>
                    <div><strong>{{ __('Reviewed By') }}:</strong>{{ $report->reviewer?->name ?: __('N/A') }}</div>
                    <div><strong>{{ __('Reviewed At') }}:</strong>{{ $report->reviewed_at?->format('M d, Y h:i A') ?: __('N/A') }}</div>
                </div>
            @endif
        </section>
    </div>
@endsection
