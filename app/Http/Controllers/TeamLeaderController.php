<?php

namespace App\Http\Controllers;

use App\Models\IncidentReport;
use App\Models\OperationalPin;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\CalapanBoundary;
use App\Support\SystemNotificationService;
use App\TeamDeploymentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeamLeaderController extends Controller
{
    public function dashboard(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForLeader(Auth::id());
        $assignedIncidents = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);
        $operationalMapData = $this->operationalMapData($teamIds);

        return view('dashboard.teamleader.dashboard', array_merge($operationalMapData, [
            'assignedIncidents' => $assignedIncidents,
            'activeCount' => $assignedIncidents->count(),
            'highCount' => $assignedIncidents->filter(fn (object $incident): bool => (int) $incident->severity_rank >= 3)->count(),
            'moderateCount' => $assignedIncidents->filter(fn (object $incident): bool => (int) $incident->severity_rank === 2)->count(),
            'lowCount' => $assignedIncidents->filter(fn (object $incident): bool => (int) $incident->severity_rank === 1)->count(),
        ]));
    }

    public function assignedIncidents(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForLeader(Auth::id());

        return view('dashboard.teamleader.assigned-incidents', [
            'assignedIncidents' => $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus),
        ]);
    }

    public function operationalMap(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForLeader(Auth::id());
        $viewData = $this->operationalMapData($teamIds);
        $viewData['assignedIncidents'] = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);

        return view('dashboard.teamleader.operational-map', $viewData);
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return array{
     *     mapIncidents: Collection<int, object>,
     *     operationalPins: Collection<int, object>,
     *     teams: Collection<int, object>
     * }
     */
    private function operationalMapData(Collection $teamIds): array
    {
        $mapIncidents = IncidentReport::leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('incident_reports.publish_state', 'published')
            ->whereNotNull('incident_reports.latitude')
            ->whereNotNull('incident_reports.longitude')
            ->select(
                'incident_reports.id',
                'incident_reports.description',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'severity_levels.map_color as severity_color'
            )
            ->get();

        $operationalPins = OperationalPin::query()
            ->forMap()
            ->leftJoin('responder_teams', 'operational_pins.team_id', '=', 'responder_teams.id')
            ->whereIn('operational_pins.team_id', $teamIds)
            ->select(
                'operational_pins.*',
                'responder_teams.name as team_name',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
            )
            ->orderByDesc('operational_pins.created_at')
            ->get()
            ->each(function (object $pin): void {
                if ($pin->pin_type === 'hazard') {
                    $pin->severity_name = $pin->severity_name
                        ? __($pin->severity_name)
                        : __('Unknown severity');
                }
            });

        $teams = DB::table('responder_teams')
            ->whereIn('id', $teamIds)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact(
            'mapIncidents',
            'operationalPins',
            'teams'
        );
    }

    public function advisories(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        $teamIds = $this->teamIdsForLeader(Auth::id());
        $user = Auth::user();
        $audienceRoleId = (int) $user->role_id;
        $assignedIncidents = $this->activeAssignmentsForTeams($teamIds, $teamDeploymentStatus);
        $teamReportIds = DB::table('dispatches')
            ->whereIn('team_id', $teamIds)
            ->pluck('report_id');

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
                            $roles->whereNull('audience_role_id');

                            if ($audienceRoleId === 5) {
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
                            } else {
                                $roles->orWhere('audience_role_id', $audienceRoleId);
                            }
                        });
                });
            })
            ->where(function ($query) use ($teamReportIds): void {
                $query->whereNull('incident_report_id');

                if ($teamReportIds->isNotEmpty()) {
                    $query->orWhereIn('incident_report_id', $teamReportIds);
                }
            })
            ->orderByDesc('sent_at')
            ->get();

        $resolvedIncidents = DB::table('dispatches')
            ->join('incident_reports', 'dispatches.report_id', '=', 'incident_reports.id')
            ->whereIn('dispatches.team_id', $teamIds)
            ->whereNotNull('dispatches.resolved_at')
            ->select(
                'incident_reports.id',
                'incident_reports.description',
                'incident_reports.landmark',
                'dispatches.resolved_at as updated_at'
            )
            ->orderByDesc('dispatches.resolved_at')
            ->limit(5)
            ->get();

        return view('dashboard.teamleader.advisories', compact(
            'assignedIncidents',
            'activeAdvisories',
            'resolvedIncidents',
        ));
    }

    public function team(): View
    {
        $teamIds = $this->teamIdsForLeader(Auth::id());
        $teams = DB::table('responder_teams')
            ->whereIn('id', $teamIds)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        $teamMembersByTeam = DB::table('responder_team_members as members')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->join('responder_teams as teams', 'teams.id', '=', 'members.team_id')
            ->whereIn('members.team_id', $teamIds)
            ->where('members.is_team_leader', false)
            ->whereNull('members.deleted_at')
            ->where('users.role_id', 2)
            ->where('users.status', 'active')
            ->whereNull('users.deleted_at')
            ->where('teams.is_active', true)
            ->whereNull('teams.deleted_at')
            ->select(
                'members.id as membership_id',
                'members.team_id',
                'members.position_title',
                'users.id as user_id',
                'users.name as user_name',
                'users.email',
                'teams.name as team_name'
            )
            ->orderBy('teams.name')
            ->orderBy('users.name')
            ->get()
            ->groupBy('team_id');
        $availableResponders = DB::table('users')
            ->where('role_id', 2)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('dashboard.teamleader.team', compact(
            'teams',
            'teamMembersByTeam',
            'availableResponders',
        ));
    }

    public function addResponder(
        Request $request,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'team_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
        ]);

        $notifyResponder = DB::transaction(function () use ($validated): bool {
            $team = $this->teamForLeader(Auth::id(), (int) $validated['team_id'], true);
            abort_unless($team, 404);

            $responder = DB::table('users')
                ->where('id', $validated['user_id'])
                ->where('role_id', 2)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'name', 'phone']);
            abort_unless($responder, 404);

            $anotherActiveMembership = DB::table('responder_team_members')
                ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
                ->where('responder_team_members.user_id', $responder->id)
                ->whereNull('responder_team_members.deleted_at')
                ->where('responder_team_members.team_id', '!=', $team->id)
                ->where('responder_teams.is_active', true)
                ->whereNull('responder_teams.deleted_at')
                ->exists();
            abort_unless(! $anotherActiveMembership, 422, __('This responder is already assigned to an active team.'));

            $membership = DB::table('responder_team_members')
                ->where('team_id', $team->id)
                ->where('user_id', $responder->id)
                ->lockForUpdate()
                ->first(['id', 'deleted_at']);

            $now = now();
            $membershipData = [
                'full_name' => $responder->name,
                'position_title' => 'Responder',
                'contact_number' => $responder->phone,
                'is_team_leader' => false,
                'deleted_at' => null,
                'updated_at' => $now,
            ];

            if ($membership) {
                DB::table('responder_team_members')
                    ->where('id', $membership->id)
                    ->update($membershipData);

                return $membership->deleted_at !== null;
            }

            DB::table('responder_team_members')->insert($membershipData + [
                'team_id' => $team->id,
                'user_id' => $responder->id,
                'created_at' => $now,
            ]);

            return true;
        });

        if ($notifyResponder) {
            $responder = User::query()->find((int) $validated['user_id']);
            $teamId = (int) $validated['team_id'];
            $teamName = DB::table('responder_teams')->where('id', $teamId)->value('name');

            if ($responder !== null) {
                $notifications->send($responder, new SystemActivityNotification(
                    event: 'team_assigned',
                    titleEn: 'You are assigned to a response team',
                    titleFil: 'Itinalaga ka sa isang response team',
                    bodyEn: 'You have been added to '.$teamName.'.',
                    bodyFil: 'Idinagdag ka sa '.$teamName.'.',
                    url: route('responder.dashboard'),
                    referenceType: 'responder_team',
                    referenceId: $teamId,
                ));
            }
        }

        return back()->with('success', __('Responder added to your team.'));
    }

    public function removeResponder(
        int $membershipId,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $userId = DB::transaction(function () use ($membershipId): int {
            $membership = DB::table('responder_team_members')
                ->where('id', $membershipId)
                ->where('is_team_leader', false)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'team_id', 'user_id']);
            abort_unless($membership, 404);

            $team = $this->teamForLeader(Auth::id(), (int) $membership->team_id, true);
            abort_unless($team, 404);

            DB::table('responder_team_members')
                ->where('id', $membership->id)
                ->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            return (int) $membership->user_id;
        });

        $responder = User::query()->find($userId);

        if ($responder !== null) {
            $notifications->send($responder, new SystemActivityNotification(
                event: 'team_membership_ended',
                titleEn: 'Team membership ended',
                titleFil: 'Natapos ang pagiging miyembro ng team',
                bodyEn: 'Your membership in the response team has ended. Your previous incident participation remains in the system history.',
                bodyFil: 'Natapos na ang pagiging miyembro mo sa response team. Nananatili sa kasaysayan ng system ang dati mong pakikilahok sa mga insidente.',
                url: route('notifications.index'),
                referenceType: 'responder_team',
                referenceId: $membershipId,
            ));
        }

        return back()->with('success', __('Responder removed from your team.'));
    }

    public function updateResponder(Request $request, int $membershipId): RedirectResponse
    {
        $validated = $request->validate([
            'position_title' => ['required', 'string', 'max:80'],
        ]);

        DB::transaction(function () use ($membershipId, $validated): void {
            $membership = DB::table('responder_team_members')
                ->where('id', $membershipId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'team_id']);
            abort_unless($membership, 404);

            $team = $this->teamForLeader(Auth::id(), (int) $membership->team_id, true);
            abort_unless($team, 404);

            DB::table('responder_team_members')
                ->where('id', $membership->id)
                ->update([
                    'position_title' => trim($validated['position_title']),
                    'updated_at' => now(),
                ]);
        });

        return back()->with('success', __('Responder responsibility updated.'));
    }

    public function storeOperationalPin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'team_id' => ['required', 'integer'],
            'incident_report_id' => ['nullable', 'integer', 'exists:incident_reports,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'pin_type' => ['required', 'in:hazard,evacuation,checkpoint,medical,other'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        if (! CalapanBoundary::isWithinAllowedLand(
            (float) $validated['latitude'],
            (float) $validated['longitude']
        )) {
            return back()
                ->withInput()
                ->withErrors(['latitude' => __('The operational pin must be within Calapan City.')]);
        }

        DB::transaction(function () use ($validated): void {
            $team = $this->teamForLeader(Auth::id(), (int) $validated['team_id'], true);
            abort_unless($team, 404);

            if (filled($validated['incident_report_id'] ?? null)) {
                $authorized = DB::table('dispatches')
                    ->where('team_id', $team->id)
                    ->where('report_id', $validated['incident_report_id'])
                    ->exists();
                abort_unless($authorized, 404);
            }

            DB::table('operational_pins')->insert([
                'team_id' => $team->id,
                'incident_report_id' => $validated['incident_report_id'] ?? null,
                'created_by' => Auth::id(),
                'title' => trim($validated['title']),
                'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
                'pin_type' => $validated['pin_type'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', __('Operational map pin created.'));
    }

    public function updateOperationalPin(Request $request, int $pinId): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'pin_type' => ['required', 'in:hazard,evacuation,checkpoint,medical,other'],
            'status' => ['required', 'in:active,resolved,archived'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        DB::transaction(function () use ($pinId, $validated): void {
            abort_unless(
                CalapanBoundary::isWithinAllowedLand(
                    (float) $validated['latitude'],
                    (float) $validated['longitude']
                ),
                422,
                __('The operational pin must be within Calapan City.')
            );

            $pin = DB::table('operational_pins')->where('id', $pinId)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($pin, 404);
            abort_unless($this->teamForLeader(Auth::id(), (int) $pin->team_id, true), 404);

            DB::table('operational_pins')->where('id', $pinId)->update([
                'title' => trim($validated['title']),
                'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
                'pin_type' => $validated['pin_type'],
                'status' => $validated['status'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', __('Operational map pin updated.'));
    }

    public function destroyOperationalPin(int $pinId): RedirectResponse
    {
        DB::transaction(function () use ($pinId): void {
            $pin = DB::table('operational_pins')->where('id', $pinId)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($pin, 404);
            abort_unless($this->teamForLeader(Auth::id(), (int) $pin->team_id, true), 404);

            DB::table('operational_pins')->where('id', $pinId)->update([
                'deleted_at' => now(),
                'status' => 'archived',
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', __('Operational map pin archived.'));
    }

    /**
     * @return Collection<int, int>
     */
    private function teamIdsForLeader(int $userId, bool $forUpdate = false): Collection
    {
        $query = DB::table('responder_team_members')
            ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
            ->where('responder_team_members.user_id', $userId)
            ->where('responder_team_members.is_team_leader', true)
            ->whereNull('responder_team_members.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at');

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->pluck('responder_teams.id');
    }

    private function teamForLeader(int $userId, int $teamId, bool $forUpdate = false): ?object
    {
        $query = DB::table('responder_teams')
            ->join('responder_team_members as leaders', 'leaders.team_id', '=', 'responder_teams.id')
            ->where('responder_teams.id', $teamId)
            ->where('leaders.user_id', $userId)
            ->where('leaders.is_team_leader', true)
            ->whereNull('leaders.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->select('responder_teams.id', 'responder_teams.name');

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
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
                'incident_reports.description',
                'incident_reports.landmark',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'dispatches.id as dispatch_id',
                'dispatches.assigned_at',
                'dispatches.dispatched_at',
                'hazard_types.name_en as hazard_name',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
                'severity_levels.severity_rank as severity_rank',
                'responder_teams.name as team_name'
            );
        $teamDeploymentStatus->constrainPendingVerification($assignments);

        return $assignments
            ->orderByDesc('severity_levels.severity_rank')
            ->orderByDesc('dispatches.assigned_at')
            ->get();
    }
}
