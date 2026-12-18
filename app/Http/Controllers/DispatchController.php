<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\SystemNotificationService;
use App\TeamDeploymentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DispatchController extends Controller
{
    public function assign(
        Request $request,
        TeamDeploymentStatus $teamDeploymentStatus,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'report_id' => ['required', 'integer', 'exists:incident_reports,id'],
            'team_id' => ['required', 'integer', 'exists:responder_teams,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $failure = DB::transaction(function () use ($validated, $teamDeploymentStatus): ?string {
            $report = DB::table('incident_reports')
                ->where('id', $validated['report_id'])
                ->where('publish_state', 'published')
                ->where('current_status_id', '!=', 4)
                ->lockForUpdate()
                ->first();

            if (! $report) {
                return 'report';
            }

            if ($teamDeploymentStatus->hasUnverifiedDeploymentForReport((int) $validated['report_id'])) {
                return 'duplicate';
            }

            $team = DB::table('responder_teams')
                ->where('id', $validated['team_id'])
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id']);

            if (! $team) {
                return 'team';
            }

            if ($teamDeploymentStatus->hasUnverifiedDeploymentForTeam((int) $team->id)) {
                return 'busy_team';
            }

            $now = now();
            DB::table('dispatches')->insert([
                'report_id' => $validated['report_id'],
                'team_id' => $validated['team_id'],
                'assigned_by' => Auth::id(),
                'assigned_at' => $now,
                'notes' => $validated['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return null;
        });

        if ($failure !== null) {
            return back()->withErrors([
                ($failure === 'team' || $failure === 'busy_team') ? 'team_id' : 'report_id' => match ($failure) {
                    'team' => __('Select an active response team.'),
                    'busy_team' => __('That response team is still in action until its verification evidence is submitted.'),
                    'duplicate' => __('That report already has an active response team.'),
                    default => __('That report is no longer available for assignment.'),
                },
            ]);
        }

        $incident = DB::table('incident_reports')
            ->where('id', $validated['report_id'])
            ->first(['id', 'description']);
        $teamName = DB::table('responder_teams')
            ->where('id', $validated['team_id'])
            ->value('name');

        $notifications->sendTo(
            User::query()
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->whereIn('id', function ($members) use ($validated): void {
                    $members->select('user_id')
                        ->from('responder_team_members')
                        ->where('team_id', $validated['team_id'])
                        ->whereNull('deleted_at');
                }),
            new SystemActivityNotification(
                event: 'incident_assigned',
                titleEn: 'New incident assignment',
                titleFil: 'Bagong itinalagang insidente',
                bodyEn: 'Your team ('.$teamName.') was assigned to incident AL-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT).': '.$incident->description,
                bodyFil: 'Itinalaga ang iyong team ('.$teamName.') sa insidente AL-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT).': '.$incident->description,
                url: route('responder.dashboard'),
                referenceType: 'incident_report',
                referenceId: (int) $incident->id,
            ),
        );

        return back()->with('success', __('Team successfully dispatched to the incident!'));
    }
}
