<?php

namespace App\Http\Controllers;

use App\Models\HazardType;
use App\Models\IncidentReport;
use App\Models\ReportPhoto;
use App\Models\SeverityLevel;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\SimplePdf;
use App\Support\SystemNotificationService;
use App\TeamDeploymentStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $status = in_array($status, ['', 'all', 'pending', 'approved', 'rejected', 'archived'], true) ? $status : 'all';

        $query = $this->buildReportQuery($request);
        $this->applyStatusFilter($query, $status);

        $reports = $query
            ->orderByDesc('reported_at')
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $pendingReports = IncidentReport::query()
            ->where('publish_state', 'pending_review')
            ->latest('reported_at')
            ->limit(8)
            ->get();

        $counts = [
            'all' => IncidentReport::withTrashed()->count(),
            'pending' => IncidentReport::where('publish_state', 'pending_review')->count(),
            'approved' => IncidentReport::where('publish_state', 'published')->count(),
            'rejected' => IncidentReport::where('publish_state', 'hidden')->whereNull('deleted_at')->count(),
            'archived' => IncidentReport::onlyTrashed()->count(),
        ];

        return view('review.index', [
            'reports' => $reports,
            'pendingReports' => $pendingReports,
            'counts' => $counts,
            'activeStatus' => $status,
            'hazardTypes' => HazardType::where('is_active', true)->orderBy('name_en')->get(),
            'severities' => SeverityLevel::orderBy('severity_rank')->get(),
            'teams' => DB::table('responder_teams')->where('is_active', true)->whereNull('deleted_at')->orderBy('name')->get(),
        ]);
    }

    public function rejected(Request $request): View
    {
        $request->merge(['status' => 'rejected']);

        return $this->index($request);
    }

    public function show(int $id): View
    {
        $report = IncidentReport::withTrashed()
            ->with([
                'reporter:id,name,phone,address,barangay,role_id',
                'photos',
                'hazardType',
                'submittedSeverity',
                'recommendedDangerLevel',
                'dangerLevel',
                'reviewer',
            ])
            ->findOrFail($id);

        $severities = SeverityLevel::orderBy('severity_rank')->get();
        $dispatch = DB::table('dispatches')
            ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->leftJoin('responder_team_members as team_leaders', function ($join): void {
                $join->on('team_leaders.team_id', '=', 'responder_teams.id')
                    ->where('team_leaders.is_team_leader', true)
                    ->whereNull('team_leaders.deleted_at');
            })
            ->leftJoin('users as team_leader_users', 'team_leader_users.id', '=', 'team_leaders.user_id')
            ->where('dispatches.report_id', $report->id)
            ->orderByDesc('dispatches.assigned_at')
            ->first([
                'responder_teams.name as team_name',
                'team_leader_users.name as team_leader_name',
                'dispatches.assigned_at',
            ]);

        $fieldReports = DB::table('responder_field_reports')
            ->leftJoin('users', 'responder_field_reports.responder_id', '=', 'users.id')
            ->leftJoin('hazard_types', 'responder_field_reports.confirmed_hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'responder_field_reports.verified_severity_id', '=', 'severity_levels.id')
            ->leftJoin('responder_teams', 'responder_field_reports.team_id', '=', 'responder_teams.id')
            ->where('responder_field_reports.incident_report_id', $report->id)
            ->orderByDesc('responder_field_reports.created_at')
            ->get([
                'responder_field_reports.*',
                'users.name as responder_name',
                'hazard_types.name_en as confirmed_hazard_name',
                'severity_levels.name_en as verified_severity_name',
                'responder_teams.name as team_name',
            ]);
        $fieldPhotosByReport = DB::table('responder_field_report_photos')
            ->whereIn('field_report_id', $fieldReports->pluck('id'))
            ->orderBy('field_report_id')
            ->orderBy('created_at')
            ->get()
            ->groupBy('field_report_id');

        return view('review.show', compact(
            'report',
            'severities',
            'dispatch',
            'fieldReports',
            'fieldPhotosByReport'
        ));
    }

    public function showPhoto(IncidentReport $report, ReportPhoto $photo): StreamedResponse
    {
        abort_unless((int) $photo->report_id === (int) $report->getKey(), 404);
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

    public function showFieldPhoto(int $fieldReportId, int $photoId): StreamedResponse
    {
        $photo = DB::table('responder_field_report_photos')
            ->join('responder_field_reports', 'responder_field_report_photos.field_report_id', '=', 'responder_field_reports.id')
            ->where('responder_field_report_photos.id', $photoId)
            ->where('responder_field_reports.id', $fieldReportId)
            ->first([
                'responder_field_report_photos.file_path',
                'responder_field_report_photos.mime_type',
            ]);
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

    public function approve(
        Request $request,
        int $id,
        TeamDeploymentStatus $teamDeploymentStatus,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'danger_level_id' => ['required', 'integer', Rule::exists('severity_levels', 'id')],
            'decision_reason' => ['required', 'string', 'max:1000'],
        ]);
        $dangerLevel = SeverityLevel::query()
            ->findOrFail((int) $validated['danger_level_id'], ['id', 'name_en', 'severity_rank']);
        $automaticAssignmentRequired = $dangerLevel->severity_rank >= 3;

        $assignedTeam = DB::transaction(function () use (
            $id,
            $validated,
            $request,
            $automaticAssignmentRequired,
            $teamDeploymentStatus,
        ): ?object {
            $report = IncidentReport::query()->lockForUpdate()->findOrFail($id);
            abort_unless($report->publish_state === 'pending_review', 404);

            $oldValues = [
                'publish_state' => $report->publish_state,
                'current_status_id' => $report->current_status_id,
                'severity_id' => $report->severity_id,
                'danger_level_id' => $report->danger_level_id,
            ];

            $report->update([
                'publish_state' => 'published',
                'current_status_id' => 2,
                'severity_id' => (int) $validated['danger_level_id'],
                'danger_level_id' => (int) $validated['danger_level_id'],
                'decision_reason' => trim($validated['decision_reason']),
                'rejection_reason' => null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $assignedTeam = null;
            if ($automaticAssignmentRequired) {
                $assignedTeam = $teamDeploymentStatus->availableTeams()
                    ->join('responder_team_members as team_leaders', function ($join): void {
                        $join->on('team_leaders.team_id', '=', 'responder_teams.id')
                            ->where('team_leaders.is_team_leader', true)
                            ->whereNull('team_leaders.deleted_at');
                    })
                    ->join('users as team_leader_users', function ($join): void {
                        $join->on('team_leader_users.id', '=', 'team_leaders.user_id')
                            ->where('team_leader_users.role_id', 5)
                            ->where('team_leader_users.status', 'active')
                            ->whereNull('team_leader_users.deleted_at');
                    })
                    ->whereExists(function (Builder $responders): void {
                        $responders
                            ->selectRaw('1')
                            ->from('responder_team_members as responder_members')
                            ->join('users as responder_users', 'responder_users.id', '=', 'responder_members.user_id')
                            ->whereColumn('responder_members.team_id', 'responder_teams.id')
                            ->where('responder_users.role_id', 2)
                            ->where('responder_users.status', 'active')
                            ->whereNull('responder_users.deleted_at')
                            ->whereNull('responder_members.deleted_at');
                    })
                    ->orderBy('responder_teams.id')
                    ->orderBy('team_leaders.id')
                    ->lockForUpdate()
                    ->first([
                        'responder_teams.id as team_id',
                        'responder_teams.name as team_name',
                        'team_leader_users.id as team_leader_id',
                        'team_leader_users.name as team_leader_name',
                    ]);

                if ($assignedTeam !== null) {
                    $now = now();
                    DB::table('dispatches')->insert([
                        'report_id' => $report->id,
                        'team_id' => $assignedTeam->team_id,
                        'assigned_by' => Auth::id(),
                        'assigned_at' => $now,
                        'notes' => 'Automatically assigned after Admin approval of a High or Critical report.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->audit($request, 'Approved incident report', 'IncidentReport', $report->id, $oldValues, [
                'publish_state' => 'published',
                'current_status_id' => 2,
                'danger_level_id' => (int) $validated['danger_level_id'],
                'decision_reason' => trim($validated['decision_reason']),
                'auto_assigned_team_id' => $assignedTeam?->team_id,
                'assigned_team_leader_id' => $assignedTeam?->team_leader_id,
            ]);

            return $assignedTeam;
        });

        $this->notifyReporter(
            $id,
            $notifications,
            'incident_approved',
            'Report approved',
            'Naaprubahan ang ulat',
            'Your hazard report was approved and published on the ALERTA incident map.',
            'Naaprubahan ang iyong ulat ng panganib at inilathala ito sa mapa ng insidente ng ALERTA.',
            'always',
        );

        if ($assignedTeam !== null) {
            $incident = DB::table('incident_reports')
                ->where('id', $id)
                ->first(['id', 'description']);
            $teamId = (int) $assignedTeam->team_id;
            $incidentNumber = 'AL-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT);
            $this->notifyTeamMembers(
                $notifications,
                $teamId,
                new SystemActivityNotification(
                    event: 'incident_assigned',
                    titleEn: 'New incident assignment',
                    titleFil: 'Bagong itinalagang insidente',
                    bodyEn: 'Your team ('.$assignedTeam->team_name.') was automatically assigned to incident '.$incidentNumber.': '.$incident->description,
                    bodyFil: 'Awtomatikong itinalaga ang iyong team ('.$assignedTeam->team_name.') sa insidente '.$incidentNumber.': '.$incident->description,
                    url: route('responder.dashboard'),
                    referenceType: 'incident_report',
                    referenceId: $id,
                ),
            );
        }

        if ($automaticAssignmentRequired && $assignedTeam === null) {
            return back()->with('error', __('Report approved and published, but no staffed available response team with an active leader was found. Assign it manually from the Action Center.'));
        }

        if ($assignedTeam !== null) {
            return back()->with('success', __('Report approved and automatically assigned to :team, led by :leader.', [
                'team' => $assignedTeam->team_name,
                'leader' => $assignedTeam->team_leader_name,
            ]));
        }

        return back()->with('success', __('Report approved and published.'));
    }

    private function notifyTeamMembers(
        SystemNotificationService $notifications,
        int $teamId,
        SystemActivityNotification $notification,
    ): void {
        $recipients = function (int $roleId) use ($teamId) {
            return User::query()
                ->where('role_id', $roleId)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->whereIn('id', function ($members) use ($teamId): void {
                    $members->select('user_id')
                        ->from('responder_team_members')
                        ->where('team_id', $teamId)
                        ->whereNull('deleted_at');
                });
        };
        $notificationFor = function (string $url) use ($notification): SystemActivityNotification {
            return new SystemActivityNotification(
                event: $notification->event,
                titleEn: $notification->titleEn,
                titleFil: $notification->titleFil,
                bodyEn: $notification->bodyEn,
                bodyFil: $notification->bodyFil,
                url: $url,
                referenceType: $notification->referenceType,
                referenceId: $notification->referenceId,
                emailMode: $notification->emailMode,
            );
        };

        $notifications->sendTo(
            $recipients(2),
            $notificationFor(route('responder.dashboard')),
        );
        $notifications->sendTo(
            $recipients(5),
            $notificationFor(route('teamleader.dashboard')),
        );
    }

    public function reject(
        Request $request,
        IncidentReport|int $report,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($report instanceof IncidentReport) {
            abort_unless($report->publish_state === 'pending_review', 404);
            $reason = trim($validated['rejection_reason']);
            $report->update([
                'publish_state' => 'hidden',
                'rejection_reason' => $reason,
                'decision_reason' => filled($validated['decision_reason'] ?? null)
                    ? trim($validated['decision_reason'])
                    : $reason,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            if ($report->reporter_id !== null) {
                $this->notifyReporter(
                    (int) $report->id,
                    $notifications,
                    'incident_rejected',
                    'Report not approved',
                    'Hindi naaprubahan ang ulat',
                    'Your hazard report was not approved: '.$reason,
                    'Hindi naaprubahan ang iyong ulat ng panganib: '.$reason,
                );
            }

            return back()->with('success', __('Report rejected and preserved.'));
        }

        $reportId = (int) $report;
        DB::transaction(function () use ($report, $validated, $request): void {
            $report = IncidentReport::query()->lockForUpdate()->findOrFail($report);
            abort_unless($report->publish_state === 'pending_review', 404);

            $reason = trim($validated['rejection_reason']);
            $oldValues = [
                'publish_state' => $report->publish_state,
                'current_status_id' => $report->current_status_id,
            ];

            $report->update([
                'publish_state' => 'hidden',
                'rejection_reason' => $reason,
                'decision_reason' => filled($validated['decision_reason'] ?? null)
                    ? trim($validated['decision_reason'])
                    : $reason,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $this->audit($request, 'Rejected incident report', 'IncidentReport', $report->id, $oldValues, [
                'publish_state' => 'hidden',
                'rejection_reason' => $reason,
            ]);
        });

        $this->notifyReporter(
            $reportId,
            $notifications,
            'incident_rejected',
            'Report not approved',
            'Hindi naaprubahan ang ulat',
            'Your hazard report was not approved: '.trim($validated['rejection_reason']),
            'Hindi naaprubahan ang iyong ulat ng panganib: '.trim($validated['rejection_reason']),
        );

        return back()->with('success', __('Report rejected and preserved.'));
    }

    private function notifyReporter(
        int $reportId,
        SystemNotificationService $notifications,
        string $event,
        string $titleEn,
        string $titleFil,
        string $bodyEn,
        string $bodyFil,
        string $emailMode = 'opt-in',
    ): void {
        $report = IncidentReport::query()->find($reportId);

        if ($report?->reporter_id === null) {
            return;
        }

        $reporter = User::query()->find($report->reporter_id);

        if ($reporter === null) {
            return;
        }

        $notifications->send($reporter, new SystemActivityNotification(
            event: $event,
            titleEn: $titleEn,
            titleFil: $titleFil,
            bodyEn: $bodyEn,
            bodyFil: $bodyFil,
            url: route('incidents.show', $reportId),
            referenceType: 'incident_report',
            referenceId: $reportId,
            emailMode: $emailMode,
        ));
    }

    public function archive(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_ids' => ['required', 'array', 'min:1', 'max:500'],
            'report_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $reports = IncidentReport::query()
                ->whereIn('id', $validated['report_ids'])
                ->lockForUpdate()
                ->get();

            foreach ($reports as $report) {
                $report->delete();
                $this->audit($request, 'Archived incident report', 'IncidentReport', $report->id, [
                    'deleted_at' => null,
                ], [
                    'deleted_at' => $report->deleted_at,
                ]);
            }
        });

        return back()->with('success', __('Selected reports have been archived.'));
    }

    public function exportPdf(Request $request, SimplePdf $pdf): StreamedResponse
    {
        $query = $this->buildReportQuery($request);
        $this->applyStatusFilter($query, $request->string('status')->toString());
        $reports = $query
            ->with(['hazardType', 'dangerLevel', 'submittedSeverity', 'reporter'])
            ->orderByDesc('reported_at')
            ->limit(500)
            ->get();

        $filters = $this->filterMeta($request);
        $lines = [];
        foreach ($reports as $report) {
            $team = DB::table('dispatches')
                ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
                ->where('dispatches.report_id', $report->id)
                ->orderByDesc('dispatches.assigned_at')
                ->value('responder_teams.name');

            $lines[] = sprintf(
                'AL-%04d | %s | %s | %s | Severity: %s | Danger: %s | Team: %s',
                $report->id,
                $report->reported_at?->format('Y-m-d h:i A') ?? '',
                $report->hazardType?->name_en ?? 'Unknown',
                match ($report->publish_state) {
                    'published' => 'Approved',
                    'hidden' => 'Rejected',
                    default => 'Pending',
                },
                $report->submittedSeverity?->name_en ?? 'N/A',
                $report->dangerLevel?->name_en ?? 'N/A',
                $team ?: 'Unassigned',
            );
        }

        $content = $pdf->generate(
            'ALERTA Incident Reports',
            array_merge(['Selected date range: '.$this->dateRangeLabel($request)], $filters),
            $lines,
        );

        $filename = 'alerta_reports_'.$this->dateRangeLabel($request, 'Y-m-d').'_'.now()->format('His').'.pdf';

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function buildReportQuery(Request $request)
    {
        $query = IncidentReport::withTrashed()
            ->with(['reporter:id,name,phone,address,barangay', 'photos', 'hazardType', 'dangerLevel', 'submittedSeverity']);

        $dateFrom = $request->date('date_from');
        $dateTo = $request->date('date_to');
        if ($dateFrom !== null) {
            $query->whereDate('reported_at', '>=', $dateFrom->toDateString());
        }
        if ($dateTo !== null) {
            $query->whereDate('reported_at', '<=', $dateTo->toDateString());
        }

        if ($request->filled('barangay')) {
            $barangay = $request->string('barangay')->toString();
            $query->whereHas('reporter', function ($reporter) use ($barangay): void {
                $reporter->where('barangay', 'like', '%'.$barangay.'%')
                    ->orWhere('address', 'like', '%'.$barangay.'%');
            });
        }
        if ($request->filled('hazard_type_id')) {
            $query->where('hazard_type_id', $request->integer('hazard_type_id'));
        }
        if ($request->filled('submitted_severity_id')) {
            $query->where('submitted_severity_id', $request->integer('submitted_severity_id'));
        }
        if ($request->filled('danger_level_id') && $request->string('danger_level_id')->toString() !== 'all') {
            $query->where('danger_level_id', $request->integer('danger_level_id'));
        }
        if ($request->filled('team_id')) {
            $teamId = $request->integer('team_id');
            $query->whereExists(function ($dispatches) use ($teamId): void {
                $dispatches->select(DB::raw('1'))
                    ->from('dispatches')
                    ->whereColumn('dispatches.report_id', 'incident_reports.id')
                    ->where('dispatches.team_id', $teamId);
            });
        }

        return $query;
    }

    private function applyStatusFilter($query, string $status): void
    {
        match ($status) {
            'pending' => $query->whereNull('deleted_at')->where('publish_state', 'pending_review'),
            'approved' => $query->whereNull('deleted_at')->where('publish_state', 'published'),
            'rejected' => $query->whereNull('deleted_at')->where('publish_state', 'hidden'),
            'archived' => $query->whereNotNull('deleted_at'),
            default => null,
        };
    }

    private function filterMeta(Request $request): array
    {
        $meta = [];
        $meta[] = 'Applied status: '.ucfirst($request->string('status')->toString() ?: 'all');
        $meta[] = 'Barangay: '.($request->string('barangay')->toString() ?: 'All');
        $meta[] = 'Hazard type: '.$this->filterName(HazardType::class, 'name_en', 'hazard_type_id', $request);
        $meta[] = 'Submitted severity: '.$this->filterName(SeverityLevel::class, 'name_en', 'submitted_severity_id', $request);
        $meta[] = 'Danger level: '.$this->filterName(SeverityLevel::class, 'name_en', 'danger_level_id', $request, 'All');
        $meta[] = 'Assigned team: '.$this->filterName('App\\Models\\ResponderTeam', 'name', 'team_id', $request);

        return $meta;
    }

    private function filterName(string $model, string $column, string $key, Request $request, string $default = 'All'): string
    {
        if (! $request->filled($key) || $request->string($key)->toString() === 'all') {
            return $default;
        }

        if ($model === 'App\\Models\\ResponderTeam') {
            return (string) DB::table('responder_teams')->where('id', $request->integer($key))->value($column) ?: $default;
        }

        return (string) $model::query()->whereKey($request->integer($key))->value($column) ?: $default;
    }

    private function dateRangeLabel(Request $request, ?string $format = null): string
    {
        $from = $request->date('date_from');
        $to = $request->date('date_to');
        $format ??= 'M d, Y';

        return ($from ? $from->format($format) : 'Any start').' - '.($to ? $to->format($format) : 'Any end');
    }

    private function audit(Request $request, string $action, string $entityType, int $entityId, array $oldValues, array $newValues): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => json_encode($oldValues, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($newValues, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
