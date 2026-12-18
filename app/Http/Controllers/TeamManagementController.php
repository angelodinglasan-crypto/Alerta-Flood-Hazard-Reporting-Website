<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\SystemNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeamManagementController extends Controller
{
    public function index(): View
    {
        $teams = DB::table('responder_teams')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $membersByTeam = DB::table('responder_team_members as members')
            ->join('users', 'members.user_id', '=', 'users.id')
            ->join('responder_teams', 'members.team_id', '=', 'responder_teams.id')
            ->whereNull('members.deleted_at')
            ->whereNull('responder_teams.deleted_at')
            ->select(
                'members.id as membership_id',
                'members.team_id',
                'members.full_name',
                'members.position_title',
                'members.is_team_leader',
                'users.id as user_id',
                'users.name',
                'users.email',
                'users.phone',
                'users.role_id',
                'users.status'
            )
            ->orderBy('responder_teams.name')
            ->orderBy('users.name')
            ->get()
            ->groupBy('team_id');

        $availableUsers = DB::table('users')
            ->whereIn('role_id', [2, 5])
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role_id']);

        $teamLeaders = DB::table('users')
            ->where('role_id', 5)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('dashboard.superadmin.teams', compact(
            'teams',
            'membersByTeam',
            'availableUsers',
            'teamLeaders'
        ));
    }

    public function store(Request $request, SystemNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'team_leader_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $teamId = DB::transaction(function () use ($validated): int {
            $leader = DB::table('users')
                ->where('id', $validated['team_leader_id'])
                ->where('role_id', 5)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'name', 'phone']);
            abort_unless($leader, 422, __('Select an active Team Leader account.'));

            $activeMembership = DB::table('responder_team_members')
                ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
                ->where('responder_team_members.user_id', $leader->id)
                ->whereNull('responder_team_members.deleted_at')
                ->where('responder_teams.is_active', true)
                ->whereNull('responder_teams.deleted_at')
                ->exists();
            abort_unless(! $activeMembership, 422, __('This team leader is already assigned to an active team.'));

            $now = now();
            $teamId = DB::table('responder_teams')->insertGetId([
                'name' => trim($validated['name']),
                'contact_number' => filled($validated['contact_number'] ?? null)
                    ? trim($validated['contact_number'])
                    : $leader->phone,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('responder_team_members')->insert([
                'team_id' => $teamId,
                'user_id' => $leader->id,
                'full_name' => $leader->name,
                'position_title' => 'Team Leader',
                'contact_number' => $leader->phone,
                'is_team_leader' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $teamId;
        });

        $teamLeader = User::query()->find((int) $validated['team_leader_id']);
        $teamName = DB::table('responder_teams')->where('id', $teamId)->value('name');

        if ($teamLeader !== null) {
            $notifications->send($teamLeader, new SystemActivityNotification(
                event: 'team_assigned',
                titleEn: 'You are assigned to a response team',
                titleFil: 'Itinalaga ka sa isang response team',
                bodyEn: 'You are the team leader of '.$teamName.'.',
                bodyFil: 'Ikaw ang team leader ng '.$teamName.'.',
                url: route('teamleader.team'),
                referenceType: 'responder_team',
                referenceId: $teamId,
            ));
        }

        return back()->with('success', __('Response team created and team leader assigned.'));
    }

    public function update(Request $request, int $teamId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($teamId, $validated): void {
            $team = DB::table('responder_teams')
                ->where('id', $teamId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_unless($team, 404);

            DB::table('responder_teams')->where('id', $teamId)->update([
                'name' => trim($validated['name']),
                'contact_number' => filled($validated['contact_number'] ?? null)
                    ? trim($validated['contact_number'])
                    : null,
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', __('Team information updated.'));
    }

    public function deactivate(int $teamId, SystemNotificationService $notifications): RedirectResponse
    {
        $memberIds = DB::transaction(function () use ($teamId): array {
            $team = DB::table('responder_teams')
                ->where('id', $teamId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_unless($team, 404);

            $now = now();
            $memberIds = DB::table('responder_team_members')
                ->where('team_id', $teamId)
                ->whereNull('deleted_at')
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->all();
            DB::table('responder_team_members')
                ->where('team_id', $teamId)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
            DB::table('responder_teams')->where('id', $teamId)->update([
                'is_active' => false,
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);

            return array_map('intval', $memberIds);
        });

        if ($memberIds !== []) {
            $notifications->sendTo(
                User::query()->whereIn('id', $memberIds)->where('status', 'active'),
                new SystemActivityNotification(
                    event: 'team_membership_ended',
                    titleEn: 'Response team deactivated',
                    titleFil: 'Na-deactivate ang response team',
                    bodyEn: 'The response team has been deactivated. Historical incident participation remains in the system.',
                    bodyFil: 'Na-deactivate ang response team. Nananatili sa system ang kasaysayan ng pakikilahok sa mga insidente.',
                    url: route('notifications.index'),
                    referenceType: 'responder_team',
                    referenceId: $teamId,
                ),
            );
        }

        return back()->with('success', __('Team deactivated and active memberships closed.'));
    }

    public function addMember(
        Request $request,
        int $teamId,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'position_title' => ['nullable', 'string', 'max:80'],
        ]);

        $notifyMember = DB::transaction(function () use ($teamId, $validated): bool {
            $team = DB::table('responder_teams')
                ->where('id', $teamId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_unless($team, 404);

            $user = DB::table('users')
                ->where('id', $validated['user_id'])
                ->whereIn('role_id', [2, 5])
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_unless($user, 404);

            $activeMembership = DB::table('responder_team_members')
                ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
                ->where('responder_team_members.user_id', $user->id)
                ->whereNull('responder_team_members.deleted_at')
                ->where('responder_team_members.team_id', '!=', $teamId)
                ->where('responder_teams.is_active', true)
                ->whereNull('responder_teams.deleted_at')
                ->exists();
            abort_unless(! $activeMembership, 422, __('This person is already assigned to an active team.'));

            $existing = DB::table('responder_team_members')
                ->where('team_id', $teamId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $now = now();
            $data = [
                'full_name' => $user->name,
                'position_title' => filled($validated['position_title'] ?? null)
                    ? trim($validated['position_title'])
                    : ($user->role_id === 5 ? 'Team Leader' : 'Responder'),
                'contact_number' => $user->phone,
                'is_team_leader' => $user->role_id === 5,
                'deleted_at' => null,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('responder_team_members')->where('id', $existing->id)->update($data);

                return $existing->deleted_at !== null;
            }

            DB::table('responder_team_members')->insert($data + [
                'team_id' => $teamId,
                'user_id' => $user->id,
                'created_at' => $now,
            ]);

            return true;
        });

        if ($notifyMember) {
            $member = User::query()->find((int) $validated['user_id']);
            $teamName = DB::table('responder_teams')->where('id', $teamId)->value('name');

            if ($member !== null) {
                $notifications->send($member, new SystemActivityNotification(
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

        return back()->with('success', __('Team member added or restored.'));
    }

    public function updateMember(Request $request, int $membershipId): RedirectResponse
    {
        $validated = $request->validate([
            'position_title' => ['required', 'string', 'max:80'],
        ]);

        DB::transaction(function () use ($membershipId, $validated): void {
            $membership = DB::table('responder_team_members')
                ->where('id', $membershipId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_unless($membership, 404);

            DB::table('responder_team_members')->where('id', $membershipId)->update([
                'position_title' => trim($validated['position_title']),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', __('Member responsibility updated.'));
    }

    public function removeMember(int $membershipId, SystemNotificationService $notifications): RedirectResponse
    {
        $userId = DB::transaction(function () use ($membershipId): int {
            $membership = DB::table('responder_team_members')
                ->where('id', $membershipId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'user_id', 'team_id']);
            abort_unless($membership, 404);
            abort_unless(! ((bool) $membership->is_team_leader), 422, __('Remove or replace the team leader before deactivating this membership.'));

            DB::table('responder_team_members')->where('id', $membershipId)->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

            return (int) $membership->user_id;
        });

        if ($userId > 0) {
            $member = User::query()->find($userId);

            if ($member !== null) {
                $notifications->send($member, new SystemActivityNotification(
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
        }

        return back()->with('success', __('Team member deactivated while historical participation is preserved.'));
    }
}
