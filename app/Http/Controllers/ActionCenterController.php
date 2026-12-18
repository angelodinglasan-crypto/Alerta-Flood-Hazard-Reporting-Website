<?php

namespace App\Http\Controllers;

use App\TeamDeploymentStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActionCenterController extends Controller
{
    public function index(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $assignableIncidents = DB::table('incident_reports')
            ->leftJoin('hazard_types', 'incident_reports.hazard_type_id', '=', 'hazard_types.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('incident_reports.publish_state', 'published')
            ->where('incident_reports.current_status_id', '!=', 4)
            ->whereNotExists(function (Builder $dispatches) use ($teamDeploymentStatus): void {
                $dispatches
                    ->selectRaw('1')
                    ->from('dispatches')
                    ->whereColumn('dispatches.report_id', 'incident_reports.id');

                $teamDeploymentStatus->constrainPendingVerification($dispatches);
            })
            ->select(
                'incident_reports.id',
                'incident_reports.description',
                'incident_reports.landmark',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.current_status_id',
                'incident_reports.reported_at',
                'incident_reports.hazard_type_id',
                'incident_reports.severity_id',
                'incident_reports.affected_individuals',
                'incident_reports.medical_assistance_required',
                'hazard_types.name_en as hazard_name',
                'severity_levels.name_en as danger_level_name',
            )
            ->orderByDesc('incident_reports.reported_at')
            ->get();

        $activeDispatchesQuery = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->select(
                'dispatches.id as dispatch_id',
                'dispatches.assigned_at',
                'dispatches.dispatched_at',
                'incident_reports.id',
                'incident_reports.description',
                'incident_reports.landmark',
                'incident_reports.medical_assistance_required',
                'severity_levels.name_en as danger_level_name',
                'responder_teams.name as team_name',
            );
        $teamDeploymentStatus->constrainPendingVerification($activeDispatchesQuery);
        $activeDispatches = $activeDispatchesQuery
            ->orderByDesc('dispatches.assigned_at')
            ->get();

        $resolvedIncidents = DB::table('incident_reports')
            ->where('current_status_id', 4)
            ->select('id', 'description', 'landmark', 'updated_at')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        $teams = $teamDeploymentStatus->teamOptions()->get();
        $hasAvailableTeams = $teams->contains(fn (object $team): bool => ! $team->is_in_action);

        return view('dashboard.admin.action-center', compact(
            'assignableIncidents',
            'activeDispatches',
            'resolvedIncidents',
            'teams',
            'hasAvailableTeams',
        ));
    }
}
