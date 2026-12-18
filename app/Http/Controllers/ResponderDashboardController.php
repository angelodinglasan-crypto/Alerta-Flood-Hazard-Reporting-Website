<?php

namespace App\Http\Controllers;

use App\Models\OperationalPin;
use App\Support\SimplePdf;
use App\TeamDeploymentStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponderDashboardController extends Controller
{
    public function index(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $user = Auth::user();
        $teamIds = $this->teamIdsForUser($user->id);
        $assignedIncidents = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);

        $activeCount = $assignedIncidents->count();
        $highCount = $assignedIncidents->where('severity_name', 'High')->count();
        $moderateCount = $assignedIncidents->where('severity_name', 'Moderate')->count();
        $lowCount = $assignedIncidents->where('severity_name', 'Low')->count();
        $fieldReportCount = $teamIds->isEmpty()
            ? 0
            : DB::table('responder_field_reports')->whereIn('team_id', $teamIds)->count();

        $mapIncidents = $this->publishedIncidentsForMap();
        $operationalHazards = OperationalPin::query()
            ->forMap()
            ->where('operational_pins.pin_type', 'hazard')
            ->whereIn('operational_pins.team_id', $teamIds)
            ->select(
                'operational_pins.id',
                'operational_pins.title',
                'operational_pins.description',
                'operational_pins.latitude',
                'operational_pins.longitude',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
            )
            ->get()
            ->each(function (object $pin): void {
                $pin->severity_name = $pin->severity_name
                    ? __($pin->severity_name)
                    : __('Unknown severity');
            });

        return view('dashboard.responder.dashboard', compact(
            'assignedIncidents',
            'activeCount',
            'highCount',
            'moderateCount',
            'lowCount',
            'fieldReportCount',
            'mapIncidents',
            'operationalHazards',
        ));
    }

    public function assignedIncidents(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForUser(Auth::id());
        $assignedIncidents = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);
        $activeCount = $assignedIncidents->count();
        $highCount = $assignedIncidents->where('severity_name', 'High')->count();
        $moderateCount = $assignedIncidents->where('severity_name', 'Moderate')->count();
        $lowCount = $assignedIncidents->where('severity_name', 'Low')->count();

        $mapIncidents = $assignedIncidents;

        $hazardTypes = DB::table('hazard_types')
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get();
        $severities = DB::table('severity_levels')
            ->orderBy('severity_rank')
            ->get();

        return view('dashboard.responder.assigned-incidents', compact(
            'assignedIncidents',
            'activeCount',
            'highCount',
            'moderateCount',
            'lowCount',
            'mapIncidents',
            'hazardTypes',
            'severities',
        ));
    }

    public function fieldReports(): View
    {
        $fieldReports = $this->fieldReportsForTeams($this->teamIdsForUser(Auth::id()));

        return view('dashboard.responder.field-reports', compact('fieldReports'));
    }

    public function advisories(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForUser(Auth::id());
        $user = Auth::user();
        $audienceRoleId = (int) $user->role_id;
        $assignedIncidents = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);
        $activeAdvisories = DB::table('advisories')
            ->where('status', 'sent')
            ->whereNull('archived_at')
            ->where(function ($audiences) use ($user, $audienceRoleId, $teamIds): void {
                $audiences->where('audience_type', 'everyone');

                if (filled($user->barangay)) {
                    $audiences->orWhere(function ($barangay) use ($user): void {
                        $barangay
                            ->where('audience_type', 'barangay')
                            ->where('audience_barangay', $user->barangay);
                    });
                }

                if (filled($user->barangay) && filled($user->sitio)) {
                    $audiences->orWhere(function ($sitio) use ($user): void {
                        $sitio
                            ->where('audience_type', 'sitio')
                            ->where('audience_barangay', $user->barangay)
                            ->where('audience_sitio', $user->sitio);
                    });
                }

                $audiences->orWhere(function ($legacy) use ($audienceRoleId, $teamIds): void {
                    $legacy
                        ->whereNull('audience_type')
                        ->where(function ($roles) use ($audienceRoleId, $teamIds): void {
                            $roles->whereNull('audience_role_id')
                                ->orWhere('audience_role_id', $audienceRoleId);

                            if ($audienceRoleId === 2 && $teamIds->isNotEmpty()) {
                                $roles->orWhere(function ($teamAdvisories) use ($teamIds): void {
                                    $teamAdvisories
                                        ->where('audience_role_id', 5)
                                        ->where(function ($targets) use ($teamIds): void {
                                            $targets
                                                ->whereNotExists(function ($subquery): void {
                                                    $subquery->selectRaw('1')
                                                        ->from('advisory_target_teams')
                                                        ->whereColumn('advisory_target_teams.advisory_id', 'advisories.id');
                                                })
                                                ->orWhereExists(function ($subquery) use ($teamIds): void {
                                                    $subquery->selectRaw('1')
                                                        ->from('advisory_target_teams')
                                                        ->whereColumn('advisory_target_teams.advisory_id', 'advisories.id')
                                                        ->whereIn('advisory_target_teams.team_id', $teamIds);
                                                });
                                        });
                                });
                            }
                        });
                });
            })
            ->where(function ($query) use ($teamIds): void {
                $query->whereNull('incident_report_id');

                if ($teamIds->isNotEmpty()) {
                    $query->orWhereIn('incident_report_id', function ($subquery) use ($teamIds): void {
                        $subquery->select('report_id')
                            ->from('dispatches')
                            ->whereIn('team_id', $teamIds);
                    });
                }
            })
            ->orderByDesc('sent_at')
            ->get();

        return view('dashboard.responder.advisories', compact('assignedIncidents', 'activeAdvisories'));
    }

    public function history(): View
    {
        $user = Auth::user();

        $teamIds = $this->teamIdsForUser($user->id);

        $historyQuery = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->leftJoin('hazard_types', 'incident_reports.hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->leftJoin('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->whereIn('dispatches.team_id', $teamIds);

        $history = (clone $historyQuery)
            ->select(
                'dispatches.id as dispatch_id',
                'incident_reports.id',
                'incident_reports.description',
                'dispatches.assigned_at',
                'dispatches.resolved_at',
                'hazard_types.name_en as hazard_name',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
                'responder_teams.name as team_name'
            )
            ->orderBy('dispatches.assigned_at', 'desc')
            ->paginate(25)
            ->withQueryString();

        $totalLogged = (clone $historyQuery)->count();
        $active = (clone $historyQuery)->whereNull('dispatches.resolved_at')->count();
        $highDanger = (clone $historyQuery)
            ->where('severity_levels.name_en', 'High')
            ->count();

        return view('dashboard.responder.history', compact('history', 'totalLogged', 'active', 'highDanger'));
    }

    public function showHistory(int $dispatchId): View
    {
        $teamIds = $this->teamIdsForUser(Auth::id());
        $dispatch = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->leftJoin('hazard_types', 'incident_reports.hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('dispatches.id', $dispatchId)
            ->whereIn('dispatches.team_id', $teamIds)
            ->first([
                'dispatches.id as dispatch_id',
                'dispatches.assigned_at',
                'dispatches.dispatched_at',
                'dispatches.arrived_at',
                'dispatches.resolved_at',
                'dispatches.notes as dispatch_notes',
                'incident_reports.id as incident_id',
                'incident_reports.description',
                'incident_reports.landmark',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.reported_at',
                'incident_reports.affected_individuals',
                'incident_reports.evacuation_required',
                'incident_reports.medical_assistance_required',
                'hazard_types.name_en as hazard_name',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
                'responder_teams.name as team_name',
            ]);

        abort_unless($dispatch, 404);

        $fieldReports = $this->fieldReportsForTeams($teamIds, $dispatchId);

        return view('dashboard.responder.history-show', compact('dispatch', 'fieldReports'));
    }

    public function exportHistory(): StreamedResponse
    {
        $user = Auth::user();
        $teamIds = $this->teamIdsForUser($user->id);

        $history = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->whereIn('dispatches.team_id', $teamIds)
            ->select('incident_reports.id', 'incident_reports.description', 'dispatches.assigned_at', 'dispatches.resolved_at')
            ->cursor();

        $now = now('Asia/Manila');
        $generatedBy = $user?->name ?? 'System';

        $callback = function () use ($history, $now, $generatedBy): void {
            $file = fopen('php://output', 'wb');

            if ($file === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                if (fwrite($file, "\xEF\xBB\xBF") !== 3) {
                    throw new \RuntimeException('Unable to write the CSV UTF-8 marker.');
                }

                $row = function (array $cells) use ($file): void {
                    if (fputcsv($file, array_map([$this, 'safeCsvCell'], $cells), ',', '"', '') === false) {
                        throw new \RuntimeException('Unable to write a CSV row.');
                    }
                };

                $row(['ALERTA - FLOOD HAZARD REPORTING SYSTEM']);
                $row(['Barangay Bucayao, Calapan City, Oriental Mindoro']);
                $row(['Responder Operation History Summary']);
                $row(['Generated:', $now->format('F j, Y g:i A')]);
                $row(['Generated by:', $generatedBy]);
                $row([]);
                $row(['No.', 'Incident ID', 'Description', 'Assigned At', 'Resolved At']);

                $count = 0;
                foreach ($history as $entry) {
                    $row([
                        ++$count,
                        $entry->id,
                        $entry->description,
                        $entry->assigned_at,
                        $entry->resolved_at,
                    ]);
                }

                $row([]);
                $row(['Total Operations:', $count]);
                $row(['Prepared by:', $generatedBy]);
                $row(['Noted by:', '____________________']);
                $row(['*** End of Report ***']);
            } finally {
                fclose($file);
            }
        };

        $filename = 'ALERTA_Responder_History_'.$now->format('Y-m-d_His').'.csv';

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportHistoryPdf(SimplePdf $pdf): StreamedResponse
    {
        $user = Auth::user();
        $teamIds = $this->teamIdsForUser($user->id);

        $history = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->whereIn('dispatches.team_id', $teamIds)
            ->select('incident_reports.id', 'incident_reports.description', 'dispatches.assigned_at', 'dispatches.resolved_at')
            ->cursor();

        $now = now('Asia/Manila');
        $generatedBy = $user?->name ?? 'System';
        $rows = [];

        foreach ($history as $entry) {
            $rows[] = [
                'AL-'.str_pad((string) $entry->id, 4, '0', STR_PAD_LEFT),
                $entry->description,
                $entry->assigned_at ? Carbon::parse($entry->assigned_at)->timezone('Asia/Manila')->format('M d, Y h:i A') : 'N/A',
                $entry->resolved_at ? Carbon::parse($entry->resolved_at)->timezone('Asia/Manila')->format('M d, Y h:i A') : 'In progress',
            ];
        }

        $content = $pdf->generateTable(
            __('Responder Operation History Summary'),
            __('Barangay Bucayao, Calapan City, Oriental Mindoro'),
            [
                'Generated '.$now->format('F j, Y g:i A').' (Asia/Manila)',
                __('Prepared by').': '.$generatedBy,
            ],
            [
                ['label' => __('Incident ID'), 'width' => 70],
                ['label' => __('Description'), 'width' => 240],
                ['label' => __('Assigned At'), 'width' => 95],
                ['label' => __('Resolved At'), 'width' => 110],
            ],
            $rows,
        );

        $filename = 'ALERTA_Responder_History_'.$now->format('Y-m-d_His').'.pdf';

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function safeCsvCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @return Collection<int, int>
     */
    private function teamIdsForUser(int $userId): Collection
    {
        return DB::table('responder_team_members')
            ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
            ->where('responder_team_members.user_id', $userId)
            ->whereNull('responder_team_members.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->pluck('responder_team_members.team_id');
    }

    /**
     * @return Collection<int, object>
     */
    private function publishedIncidentsForMap(): Collection
    {
        return DB::table('incident_reports')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('incident_reports.publish_state', 'published')
            ->where('incident_reports.current_status_id', '!=', 4)
            ->select(
                'incident_reports.id',
                'incident_reports.hazard_type_id',
                'incident_reports.severity_id',
                'incident_reports.description',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.medical_assistance_required',
                'severity_levels.map_color as severity_color',
            )
            ->get();
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return Collection<int, object>
     */
    private function fieldReportsForTeams(Collection $teamIds, ?int $dispatchId = null): Collection
    {
        if ($teamIds->isEmpty()) {
            return collect();
        }

        $query = DB::table('responder_field_reports')
            ->join('dispatches', 'responder_field_reports.dispatch_id', '=', 'dispatches.id')
            ->join('incident_reports', 'responder_field_reports.incident_report_id', '=', 'incident_reports.id')
            ->join('responder_teams', 'responder_field_reports.team_id', '=', 'responder_teams.id')
            ->leftJoin('hazard_types', 'responder_field_reports.confirmed_hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'responder_field_reports.verified_severity_id', '=', 'severity_levels.id')
            ->whereIn('responder_field_reports.team_id', $teamIds);

        if ($dispatchId !== null) {
            $query->where('responder_field_reports.dispatch_id', $dispatchId);
        }

        $fieldReports = $query
            ->orderByDesc('responder_field_reports.created_at')
            ->limit(50)
            ->get([
                'responder_field_reports.id',
                'responder_field_reports.dispatch_id',
                'responder_field_reports.incident_report_id',
                'responder_field_reports.responder_id',
                'responder_field_reports.actual_conditions',
                'responder_field_reports.confirmed_hazard_type_id',
                'responder_field_reports.verified_severity_id',
                'responder_field_reports.affected_individuals',
                'responder_field_reports.evacuation_required',
                'responder_field_reports.medical_assistance_required',
                'responder_field_reports.other_observations',
                'responder_field_reports.operation_status',
                'responder_field_reports.created_at',
                'incident_reports.description as incident_description',
                'incident_reports.landmark',
                'hazard_types.name_en as confirmed_hazard_name',
                'severity_levels.name_en as verified_severity_name',
                'severity_levels.map_color as verified_severity_color',
                'responder_teams.name as team_name',
            ]);

        if ($fieldReports->isEmpty()) {
            return $fieldReports;
        }

        $photosByReport = DB::table('responder_field_report_photos')
            ->whereIn('field_report_id', $fieldReports->pluck('id'))
            ->orderBy('created_at')
            ->get(['id', 'field_report_id', 'mime_type', 'created_at'])
            ->groupBy('field_report_id');

        return $fieldReports->each(function (object $fieldReport) use ($photosByReport): void {
            $fieldReport->photos = $photosByReport->get($fieldReport->id, collect());
        });
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return Collection<int, object>
     */
    private function activeAssignmentsForTeams(Collection $teamIds, TeamDeploymentStatus $teamDeploymentStatus): Collection
    {
        if ($teamIds->isEmpty()) {
            return collect();
        }

        $assignments = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->leftJoin('hazard_types', 'incident_reports.hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->whereIn('dispatches.team_id', $teamIds)
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->where('incident_reports.publish_state', 'published')
            ->select(
                'incident_reports.id',
                'incident_reports.hazard_type_id',
                'incident_reports.severity_id',
                'incident_reports.description',
                'incident_reports.landmark',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.medical_assistance_required',
                'dispatches.id as dispatch_id',
                'dispatches.assigned_at',
                'dispatches.dispatched_at',
                'hazard_types.name_en as hazard_name',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
                'responder_teams.name as team_name'
            );
        $teamDeploymentStatus->constrainPendingVerification($assignments);

        return $assignments->orderByDesc('dispatches.assigned_at')->get();
    }
}
