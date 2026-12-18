<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $notifications = $user->notifications()->latest()->paginate(25);
        $barangays = collect(AuthController::CALAPAN_BARANGAYS);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
            'barangays' => $barangays->sort()->values(),
            'user' => $user,
        ]);
    }

    public function showIncidentDetails(Request $request, int $reportId): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $roleId = (int) $user->role_id;

        if ($roleId === 1) {
            return redirect()->route('incidents.show', $reportId);
        }

        if ($roleId === 3) {
            return redirect()->route('review.show', $reportId);
        }

        abort_unless(in_array($roleId, [2, 5], true), 404);

        $dispatchId = DB::table('dispatches')
            ->join('responder_team_members', 'dispatches.team_id', '=', 'responder_team_members.team_id')
            ->join('responder_teams', 'dispatches.team_id', '=', 'responder_teams.id')
            ->where('dispatches.report_id', $reportId)
            ->where('responder_team_members.user_id', $user->id)
            ->whereNull('responder_team_members.deleted_at')
            ->where('responder_teams.is_active', true)
            ->whereNull('responder_teams.deleted_at')
            ->orderByDesc('dispatches.assigned_at')
            ->value('dispatches.id');

        abort_unless($dispatchId, 404);

        $routeName = $roleId === 5 ? 'teamleader.history.show' : 'responder.history.show';

        return redirect()->route($routeName, (int) $dispatchId);
    }

    public function markRead(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $this->authenticatedUser($request)
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        return back()->with('success', __('Notification marked as read.'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->authenticatedUser($request)
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back()->with('success', __('All notifications marked as read.'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $validated = $request->validate([
            'email_opt_in' => ['nullable', 'boolean'],
            'barangay' => ['required', 'string', 'max:150', Rule::in(AuthController::CALAPAN_BARANGAYS)],
            'sitio' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update([
            'email_opt_in' => $request->boolean('email_opt_in'),
            'barangay' => trim($validated['barangay']),
            'sitio' => filled($validated['sitio'] ?? null) ? trim($validated['sitio']) : null,
        ]);

        return back()->with('success', __('Notification preferences and location updated.'));
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
