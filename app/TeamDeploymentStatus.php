<?php

namespace App;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TeamDeploymentStatus
{
    public function availableTeams(): Builder
    {
        return $this->activeTeams()
            ->whereNotExists(function (Builder $dispatches): void {
                $dispatches
                    ->selectRaw('1')
                    ->from('dispatches')
                    ->whereColumn('dispatches.team_id', 'responder_teams.id');

                $this->constrainPendingVerification($dispatches);
            });
    }

    public function teamOptions(): Builder
    {
        return $this->activeTeams()
            ->select('id', 'name')
            ->selectSub(function (Builder $dispatches): void {
                $dispatches
                    ->selectRaw('1')
                    ->from('dispatches')
                    ->whereColumn('dispatches.team_id', 'responder_teams.id')
                    ->limit(1);

                $this->constrainPendingVerification($dispatches);
            }, 'is_in_action')
            ->orderBy('name');
    }

    public function busyTeams(): Builder
    {
        return $this->activeTeams()
            ->whereExists(function (Builder $dispatches): void {
                $dispatches
                    ->selectRaw('1')
                    ->from('dispatches')
                    ->whereColumn('dispatches.team_id', 'responder_teams.id');

                $this->constrainPendingVerification($dispatches);
            });
    }

    /**
     * @return array{verifiedDeployments: int, awaitingVerification: int, teamsInAction: int, availableTeams: int}
     */
    public function dashboardStats(): array
    {
        $verifiedDeployments = DB::table('dispatches')
            ->whereNotNull('resolved_at')
            ->whereExists(function (Builder $evidence): void {
                $evidence
                    ->selectRaw('1')
                    ->from('dispatch_evidence')
                    ->whereColumn('dispatch_evidence.dispatch_id', 'dispatches.id');
            })
            ->count();

        $awaitingVerification = DB::table('dispatches');
        $this->constrainPendingVerification($awaitingVerification);

        return [
            'verifiedDeployments' => $verifiedDeployments,
            'awaitingVerification' => $awaitingVerification->count(),
            'teamsInAction' => $this->busyTeams()->count(),
            'availableTeams' => $this->availableTeams()->count(),
        ];
    }

    public function hasUnverifiedDeploymentForReport(int $reportId): bool
    {
        $dispatches = DB::table('dispatches')
            ->where('report_id', $reportId);

        $this->constrainPendingVerification($dispatches);

        return $dispatches->exists();
    }

    public function hasUnverifiedDeploymentForTeam(int $teamId): bool
    {
        $dispatches = DB::table('dispatches')
            ->where('team_id', $teamId);

        $this->constrainPendingVerification($dispatches);

        return $dispatches->exists();
    }

    private function activeTeams(): Builder
    {
        return DB::table('responder_teams')
            ->where('is_active', true)
            ->whereNull('responder_teams.deleted_at');
    }

    public function constrainPendingVerification(Builder $dispatches): void
    {
        $dispatches->where(function (Builder $dispatches): void {
            $dispatches
                ->whereNull('dispatches.resolved_at')
                ->orWhereNotExists(function (Builder $evidence): void {
                    $evidence
                        ->selectRaw('1')
                        ->from('dispatch_evidence')
                        ->whereColumn('dispatch_evidence.dispatch_id', 'dispatches.id');
                });
        });
    }
}
