<?php

namespace App\Http\Controllers;

use App\Mail\UserApplicationRejected;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\SystemNotificationService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\RfcComplianceException;

class UserController extends Controller
{
    public function index(): View
    {
        $users = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->whereIn('users.status', ['active', 'pending', 'suspended'])
            ->where(function (Builder $query): void {
                $query->whereNull('users.deleted_at')
                    ->orWhereIn('users.application_status', ['rejected', 'archived']);
            })
            ->select('users.*', 'roles.name as role_name')
            ->orderBy('users.created_at', 'desc')
            ->get();

        return view('dashboard.superadmin.users', compact('users'));
    }

    public function nationalId(int $id): StreamedResponse
    {
        $user = User::withTrashed()->findOrFail($id);
        $path = $user->national_id_path;

        abort_unless(is_string($path) && $path !== '', 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response(
            $path,
            'national-id.'.$extension,
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function updateRole(
        Request $request,
        int $id,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])],
        ]);
        $roleId = (int) $validated['role_id'];

        DB::transaction(function () use ($id, $roleId): void {
            $user = User::withTrashed()->lockForUpdate()->findOrFail($id);
            abort_if(in_array($user->application_status, ['rejected', 'archived'], true), 404);
            $currentSuperadmin = User::withTrashed()
                ->where('role_id', 4)
                ->lockForUpdate()
                ->first();

            if ($roleId === 4) {
                abort_unless(
                    $user->status === 'active' && in_array($user->application_status, ['approved', null], true),
                    422,
                    __('Only an approved, active account can become Superadmin.'),
                );

                if ($currentSuperadmin !== null && $currentSuperadmin->id !== $user->id) {
                    abort_unless((int) Auth::id() === (int) $currentSuperadmin->id, 403);
                    $currentSuperadmin->update(['role_id' => 3]);
                }
            } elseif ($user->role_id === 4 && $roleId !== 4) {
                abort(422, __('The Superadmin role must be transferred, not removed.'));
            }

            $user->update(['role_id' => $roleId]);

            if ($roleId === 5) {
                $this->ensureTeamLeaderResponseTeam($user);
            }
        });

        if ($roleId === 5) {
            $user = User::query()->find($id);
            $team = DB::table('responder_team_members')
                ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
                ->where('responder_team_members.user_id', $id)
                ->where('responder_team_members.is_team_leader', true)
                ->whereNull('responder_team_members.deleted_at')
                ->where('responder_teams.is_active', true)
                ->whereNull('responder_teams.deleted_at')
                ->first(['responder_teams.id', 'responder_teams.name']);

            if ($user !== null && $team !== null) {
                $notifications->send($user, new SystemActivityNotification(
                    event: 'team_assigned',
                    titleEn: 'You are assigned to a response team',
                    titleFil: 'Itinalaga ka sa isang response team',
                    bodyEn: 'You are the team leader of '.$team->name.'.',
                    bodyFil: 'Ikaw ang team leader ng '.$team->name.'.',
                    url: route('teamleader.team'),
                    referenceType: 'responder_team',
                    referenceId: (int) $team->id,
                ));
            }
        }

        return back()->with('success', __('User role updated successfully.'));
    }

    public function updateNote(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['present', 'nullable', 'string', 'max:1000'],
        ]);
        $note = trim($validated['note'] ?? '');

        DB::transaction(function () use ($id, $note): void {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            abort_unless(str_ends_with(strtolower($user->email ?? ''), '@alerta.com'), 404);

            $user->update([
                'admin_note' => $note === '' ? null : $note,
            ]);
        });

        return back()->with('success', __('Account note saved.'));
    }

    private function ensureTeamLeaderResponseTeam(User $user): void
    {
        $hasActiveTeam = DB::table('responder_team_members')
            ->join('responder_teams', 'responder_team_members.team_id', '=', 'responder_teams.id')
            ->where('responder_team_members.user_id', $user->id)
            ->where('responder_team_members.is_team_leader', true)
            ->whereNull('responder_team_members.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->exists();

        if ($hasActiveTeam) {
            return;
        }

        $baseTeamName = mb_substr(trim($user->name), 0, 120);
        $teamName = $baseTeamName;
        $suffix = 2;

        while (DB::table('responder_teams')->where('name', $teamName)->exists()) {
            $suffixLabel = ' ('.$suffix.')';
            $teamName = mb_substr($baseTeamName, 0, 120 - mb_strlen($suffixLabel)).$suffixLabel;
            $suffix++;
        }

        $now = now();
        $teamId = DB::table('responder_teams')->insertGetId([
            'name' => $teamName,
            'contact_number' => $user->phone,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('responder_team_members')->insert([
            'team_id' => $teamId,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'position_title' => 'Team Leader',
            'contact_number' => $user->phone,
            'is_team_leader' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    // --- ADD THESE TWO FUNCTIONS ---
    public function approve(int $id, SystemNotificationService $notifications): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            abort_unless($user->application_status === 'pending' || ($user->application_status === null && $user->status === 'pending'), 404);
            $user->update([
                'status' => 'active',
                'application_status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        $user = User::query()->find($id);

        if ($user !== null) {
            $notifications->send($user, new SystemActivityNotification(
                event: 'account_approved',
                titleEn: 'Account approved',
                titleFil: 'Naaprubahan ang account',
                bodyEn: 'Your ALERTA account is approved and ready to use.',
                bodyFil: 'Naaprubahan na ang iyong ALERTA account at maaari mo na itong gamitin.',
                url: route('login'),
                referenceType: 'user',
                referenceId: $user->id,
            ));
        }

        return back()->with('success', __('User account has been approved and activated.'));
    }

    public function deactivate(int $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        abort_if($user->role_id === 4, 422, __('The Superadmin account cannot be deactivated.'));
        $user->update(['status' => 'suspended']);

        return back()->with('success', __('User account has been suspended.'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $user = User::withTrashed()->lockForUpdate()->findOrFail($id);
            abort_unless($user->status === 'suspended', 404);
            abort_if($user->role_id === 4, 422, __('The Superadmin account cannot be archived.'));
            abort_if($user->application_status === 'archived', 404);
            $previousApplicationStatus = $user->application_status;
            $previousEmail = $user->email;
            $previousPhone = $user->phone;
            $releasedEmail = 'archived-account-'.$user->id.'@invalid.invalid';
            $user->update([
                'application_status' => 'archived',
                'email' => $releasedEmail,
                'phone' => null,
            ]);

            DB::table('audit_logs')->insert([
                'actor_id' => Auth::id(),
                'action' => 'Archived suspended user account',
                'entity_type' => 'Account',
                'entity_id' => $user->id,
                'old_values' => json_encode([
                    'status' => 'suspended',
                    'application_status' => $previousApplicationStatus,
                    'email' => $previousEmail,
                    'phone' => $previousPhone,
                ], JSON_THROW_ON_ERROR),
                'new_values' => json_encode([
                    'application_status' => 'archived',
                    'email' => $releasedEmail,
                    'phone' => null,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', __('Suspended account has been archived and preserved.'));
    }

    public function reject(
        Request $request,
        int $id,
        SystemNotificationService $notifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $user = DB::transaction(function () use ($request, $id, $validated): User {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            abort_unless($user->status === 'pending', 404);

            $user->update([
                'status' => 'suspended',
                'application_status' => 'rejected',
                'rejection_reason' => $validated['reason'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // Soft delete to free up the email
            $user->delete();

            DB::table('audit_logs')->insert([
                'actor_id' => Auth::id(),
                'action' => 'Rejected user account',
                'entity_type' => 'Account',
                'entity_id' => $user->id,
                'old_values' => json_encode(['status' => 'pending', 'email' => $user->email]),
                'new_values' => json_encode(['application_status' => 'rejected', 'reason' => $validated['reason']]),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'created_at' => now(),
            ]);

            return $user;
        });

        $emailSent = false;

        if (is_string($user->email) && $user->email !== '') {
            try {
                Mail::to($user->email)->send(
                    new UserApplicationRejected(
                        $user->name,
                        $validated['reason'],
                        $user->preferredLocale(),
                    ),
                );
                $emailSent = true;
            } catch (TransportExceptionInterface|RfcComplianceException) {
                $emailSent = false;
            }
        }

        $notifications->send($user, new SystemActivityNotification(
            event: 'account_rejected',
            titleEn: 'Account application not approved',
            titleFil: 'Hindi naaprubahan ang aplikasyon ng account',
            bodyEn: 'Your ALERTA account application was not approved: '.$validated['reason'],
            bodyFil: 'Hindi naaprubahan ang iyong aplikasyon para sa ALERTA: '.$validated['reason'],
            referenceType: 'user',
            referenceId: $user->id,
            emailMode: 'never',
        ));

        if ($emailSent) {
            return back()->with('success', __('User application rejected. The applicant was notified by email.'));
        }

        return back()->with('success', __('User application rejected. The email notification could not be sent.'));
    }
}
