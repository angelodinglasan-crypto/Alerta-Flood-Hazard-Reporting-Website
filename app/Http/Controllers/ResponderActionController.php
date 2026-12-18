<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\SystemNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResponderActionController extends Controller
{
    public function fieldEvidence(int $fieldReportId, int $photoId): StreamedResponse
    {
        $membershipTeamIds = DB::table('responder_team_members')
            ->where('user_id', Auth::id())
            ->whereNull('deleted_at')
            ->pluck('team_id');

        $photo = DB::table('responder_field_report_photos')
            ->join('responder_field_reports', 'responder_field_report_photos.field_report_id', '=', 'responder_field_reports.id')
            ->where('responder_field_report_photos.id', $photoId)
            ->where('responder_field_reports.id', $fieldReportId)
            ->whereIn('responder_field_reports.team_id', $membershipTeamIds)
            ->first(['responder_field_report_photos.file_path', 'responder_field_report_photos.mime_type']);
        abort_unless($photo, 404);
        abort_unless(in_array($photo->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($photo->file_path), 404);

        return $disk->response(
            $photo->file_path,
            null,
            [
                'Cache-Control' => 'private, no-store',
                'Content-Type' => $photo->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function fieldReport(
        Request $request,
        int $dispatchId,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'actual_conditions' => ['required', 'string', 'min:20', 'max:5000'],
            'confirmed_hazard_type_id' => ['required', 'integer', 'exists:hazard_types,id'],
            'verified_severity_id' => ['required', 'integer', 'exists:severity_levels,id'],
            'affected_individuals' => ['required', 'integer', 'min:0', 'max:1000000'],
            'evacuation_required' => ['nullable', 'boolean'],
            'medical_assistance_required' => ['nullable', 'boolean'],
            'other_observations' => ['nullable', 'string', 'max:5000'],
            'operation_status' => ['required', 'in:ongoing,resolved'],
            'field_evidence' => ['nullable', 'array', 'max:5'],
            'field_evidence.*' => ['image', 'mimes:jpeg,png,webp', 'max:10240'],
        ]);

        $dispatch = DB::table('dispatches')->where('id', $dispatchId)->first();
        abort_unless($dispatch, 404);

        $isAssignedResponder = DB::table('responder_team_members')
            ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
            ->where('responder_team_members.team_id', $dispatch->team_id)
            ->where('responder_team_members.user_id', Auth::id())
            ->whereNull('responder_team_members.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->exists();
        abort_unless($isAssignedResponder, 404);

        $now = now();
        $storedPhotos = [];

        try {
            $allClearAdvisoryId = DB::transaction(function () use ($dispatchId, $validated, $request, $now, &$storedPhotos): ?int {
                $lockedDispatch = DB::table('dispatches')->where('id', $dispatchId)->lockForUpdate()->first();
                abort_unless($lockedDispatch, 404);

                $incident = DB::table('incident_reports')
                    ->where('id', $lockedDispatch->report_id)
                    ->where('publish_state', 'published')
                    ->lockForUpdate()
                    ->first();
                abort_unless($incident, 404);

                $fieldReportId = DB::table('responder_field_reports')->insertGetId([
                    'dispatch_id' => $dispatchId,
                    'incident_report_id' => $incident->id,
                    'responder_id' => Auth::id(),
                    'team_id' => $lockedDispatch->team_id,
                    'actual_conditions' => trim($validated['actual_conditions']),
                    'confirmed_hazard_type_id' => $validated['confirmed_hazard_type_id'],
                    'verified_severity_id' => $validated['verified_severity_id'],
                    'affected_individuals' => $validated['affected_individuals'],
                    'evacuation_required' => $request->boolean('evacuation_required'),
                    'medical_assistance_required' => $request->boolean('medical_assistance_required'),
                    'other_observations' => filled($validated['other_observations'] ?? null)
                        ? trim($validated['other_observations'])
                        : null,
                    'operation_status' => $validated['operation_status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ((array) ($request->file('field_evidence') ?? []) as $evidencePhoto) {
                    $path = $evidencePhoto->store('responder-field-evidence', 'local');
                    if (! is_string($path)) {
                        throw new RuntimeException('Unable to store responder field evidence.');
                    }
                    $storedPhotos[] = $path;

                    DB::table('responder_field_report_photos')->insert([
                        'field_report_id' => $fieldReportId,
                        'uploaded_by' => Auth::id(),
                        'file_path' => $path,
                        'mime_type' => $evidencePhoto->getMimeType(),
                        'file_size_bytes' => (int) $evidencePhoto->getSize(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('incident_reports')
                    ->where('id', $incident->id)
                    ->update([
                        'hazard_type_id' => $validated['confirmed_hazard_type_id'],
                        'severity_id' => $validated['verified_severity_id'],
                        'danger_level_id' => $validated['verified_severity_id'],
                        'affected_individuals' => $validated['affected_individuals'],
                        'evacuation_required' => $request->boolean('evacuation_required'),
                        'medical_assistance_required' => $request->boolean('medical_assistance_required'),
                        'current_status_id' => $validated['operation_status'] === 'resolved' ? 4 : 3,
                        'updated_at' => $now,
                    ]);

                DB::table('dispatches')
                    ->where('id', $dispatchId)
                    ->update([
                        'dispatched_at' => $lockedDispatch->dispatched_at ?? $now,
                        'arrived_at' => $lockedDispatch->arrived_at ?? $now,
                        'resolved_at' => $validated['operation_status'] === 'resolved' ? $now : null,
                        'updated_at' => $now,
                    ]);

                DB::table('report_status_history')->insert([
                    'report_id' => $incident->id,
                    'from_status_id' => $incident->current_status_id,
                    'to_status_id' => $validated['operation_status'] === 'resolved' ? 4 : 3,
                    'changed_by' => Auth::id(),
                    'remarks' => trim($validated['actual_conditions']),
                    'changed_at' => $now,
                ]);

                DB::table('audit_logs')->insert([
                    'actor_id' => Auth::id(),
                    'action' => 'Submitted responder field report',
                    'entity_type' => 'IncidentReport',
                    'entity_id' => $incident->id,
                    'old_values' => json_encode([
                        'current_status_id' => $incident->current_status_id,
                        'severity_id' => $incident->severity_id,
                        'affected_individuals' => $incident->affected_individuals ?? 0,
                    ], JSON_THROW_ON_ERROR),
                    'new_values' => json_encode([
                        'operation_status' => $validated['operation_status'],
                        'severity_id' => $validated['verified_severity_id'],
                        'affected_individuals' => $validated['affected_individuals'],
                        'medical_assistance_required' => $request->boolean('medical_assistance_required'),
                    ], JSON_THROW_ON_ERROR),
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    'created_at' => $now,
                ]);

                return $validated['operation_status'] === 'resolved'
                    ? $this->createAllClearAdvisoryIfNeeded($incident, $request)
                    : null;
            });
        } catch (Throwable $exception) {
            foreach ($storedPhotos as $storedPhoto) {
                $this->deleteEvidenceFile($storedPhoto);
            }
            throw $exception;
        }

        $updatedIncident = DB::table('incident_reports')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('incident_reports.id', $dispatch->report_id)
            ->first([
                'incident_reports.id',
                'incident_reports.reporter_id',
                'incident_reports.description',
                'severity_levels.name_en as severity_name',
            ]);
        abort_if($updatedIncident === null, 404);

        $statusEn = $validated['operation_status'] === 'resolved' ? 'resolved' : 'ongoing';
        $statusFil = $validated['operation_status'] === 'resolved' ? 'nalutas na' : 'patuloy';
        $severityEn = $updatedIncident->severity_name ?: 'unknown';
        $severityFil = match (strtolower($severityEn)) {
            'high', 'critical' => 'mataas',
            'moderate' => 'katamtaman',
            'low' => 'mababa',
            default => $severityEn,
        };
        $evacuationEn = $request->boolean('evacuation_required') ? ' Evacuation is required.' : '';
        $evacuationFil = $request->boolean('evacuation_required') ? ' Kailangan ng paglikas.' : '';
        $medicalEn = $request->boolean('medical_assistance_required') ? ' Medical assistance is required.' : '';
        $medicalFil = $request->boolean('medical_assistance_required') ? ' Kailangan ng tulong medikal.' : '';
        $incidentNumber = 'AL-'.str_pad((string) $updatedIncident->id, 4, '0', STR_PAD_LEFT);
        $bodyEn = $incidentNumber.' update: '.$severityEn.' severity, '
            .$validated['affected_individuals'].' affected, operation '.$statusEn.'.'
            .$evacuationEn.$medicalEn;
        $bodyFil = 'Update sa '.$incidentNumber.': antas ng panganib na '.$severityFil.', '
            .$validated['affected_individuals'].' ang apektado, '.$statusFil.' ang operasyon.'
            .$evacuationFil.$medicalFil;
        $activity = new SystemActivityNotification(
            event: 'responder_update',
            titleEn: 'Responder field update',
            titleFil: 'Update mula sa responder',
            bodyEn: $bodyEn,
            bodyFil: $bodyFil,
            url: route('admin.action-center'),
            referenceType: 'incident_report',
            referenceId: (int) $updatedIncident->id,
        );

        $notifications->sendTo(
            User::query()
                ->whereIn('role_id', [3, 4])
                ->where('status', 'active')
                ->whereNull('deleted_at'),
            $activity,
        );

        if ($updatedIncident->reporter_id !== null) {
            $reporter = User::query()->find($updatedIncident->reporter_id);

            if ($reporter !== null) {
                if ($validated['operation_status'] === 'resolved') {
                    $notifications->send($reporter, new SystemActivityNotification(
                        event: 'incident_resolved',
                        titleEn: 'Incident resolved',
                        titleFil: 'Nalutas na ang insidente',
                        bodyEn: 'Your incident report '.$incidentNumber.' has been resolved by the response team.',
                        bodyFil: 'Nalutas na ng response team ang iyong ulat na insidente '.$incidentNumber.'.',
                        url: route('incidents.show', (int) $updatedIncident->id),
                        referenceType: 'incident_report',
                        referenceId: (int) $updatedIncident->id,
                        emailMode: 'always',
                    ));
                } else {
                    $notifications->send($reporter, new SystemActivityNotification(
                        event: 'responder_update',
                        titleEn: 'Update on your incident report',
                        titleFil: 'Update sa iyong ulat ng insidente',
                        bodyEn: $bodyEn,
                        bodyFil: $bodyFil,
                        url: route('incidents.show', (int) $updatedIncident->id),
                        referenceType: 'incident_report',
                        referenceId: (int) $updatedIncident->id,
                    ));
                }
            }
        }

        if ($allClearAdvisoryId !== null) {
            $notifications->notifyAdvisory($allClearAdvisoryId);
        }

        $message = $validated['operation_status'] === 'resolved'
            ? __('Field report submitted and incident marked resolved.')
            : __('Field report submitted; incident remains ongoing.');

        return back()->with('success', $message);
    }

    public function resolve(Request $request, int $dispatchId): RedirectResponse {
        $request->merge([
            'actual_conditions' => $request->input('actual_conditions')
                ?? $request->input('verification_observations')
                ?? '',
            'operation_status' => 'resolved',
            'confirmed_hazard_type_id' => $request->input('confirmed_hazard_type_id')
                ?? DB::table('dispatches')
                    ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
                    ->where('dispatches.id', $dispatchId)
                    ->value('incident_reports.hazard_type_id'),
            'verified_severity_id' => $request->input('verified_severity_id')
                ?? DB::table('dispatches')
                    ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
                    ->where('dispatches.id', $dispatchId)
                    ->value('incident_reports.severity_id'),
            'affected_individuals' => $request->input('affected_individuals', 0),
        ]);
        if ($request->hasFile('evidence_photo')) {
            $request->files->set('field_evidence', [$request->file('evidence_photo')]);
        }

        return $this->fieldReport($request, $dispatchId);
    }

    private function createAllClearAdvisoryIfNeeded(object $incident, Request $request): ?int
    {
        $exists = DB::table('advisories')
            ->where('type', 'all_clear')
            ->where('incident_report_id', $incident->id)
            ->where('status', 'sent')
            ->exists();
        if ($exists) {
            return null;
        }

        $now = now();
        $location = $incident->landmark ?: "{$incident->latitude}, {$incident->longitude}";
        $description = Str::limit($incident->description, 150);
        $advisoryId = DB::table('advisories')->insertGetId([
            'type' => 'all_clear',
            'incident_report_id' => $incident->id,
            'title_en' => 'Incident Resolved: '.$description,
            'body_en' => "The hazard reported at {$location} has been resolved by the response team.",
            'title_fil' => 'Nalutas na ang Insidente: '.$description,
            'body_fil' => "Nalutas na ng response team ang hazard na iniulat sa {$location}.",
            'status' => 'sent',
            'created_by' => Auth::id(),
            'approved_by' => Auth::id(),
            'approved_at' => $now,
            'sent_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $advisoryId;
    }

    private function deleteEvidenceFile(string $evidencePath): void
    {
        if (! Storage::disk('local')->delete($evidencePath)) {
            Log::error('Unable to remove a dispatch verification photo after its transaction failed.', [
                'file_path' => $evidencePath,
            ]);
        }
    }
}
