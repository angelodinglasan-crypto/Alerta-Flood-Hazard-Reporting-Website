<?php

use App\Http\Controllers\ActionCenterController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdvisoryController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitizenDashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\EvacuationController;
use App\Http\Controllers\IncidentReportController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\ResponderActionController;
use App\Http\Controllers\ResponderDashboardController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SuperadminController;
use App\Http\Controllers\TeamLeaderController;
use App\Http\Controllers\TeamManagementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::get('/register/restricted', [AuthController::class, 'showRegistrationRestriction'])
    ->name('register.restricted');
Route::get('/verify-email', [AuthController::class, 'showEmailVerification'])->name('verification.notice');
Route::post('/verify-email', [AuthController::class, 'verifyEmail'])
    ->middleware('throttle:10,1')
    ->name('verification.verify');
Route::post('/verify-email/resend', [AuthController::class, 'resendEmailVerification'])
    ->middleware('throttle:3,10')
    ->name('verification.resend');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', function () {
    return redirect()->route('login');
});
Route::get('/map', [MapController::class, 'index'])->name('map');
Route::get('/report', [ReportController::class, 'create'])->name('report.create');
Route::post('/report', [ReportController::class, 'store'])->middleware('throttle:5,1')->name('report.store');
Route::get('/incidents', [IncidentReportController::class, 'index'])->name('incidents.index');
Route::get('/advisories', [AdvisoryController::class, 'index'])->name('advisories.index');
Route::get('/evacuation', [EvacuationController::class, 'index'])->name('evacuation.index');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])
        ->whereUuid('notificationId')
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::put('/notifications/preferences', [NotificationController::class, 'updatePreferences'])
        ->name('notifications.preferences.update');
    Route::get('/notifications/incidents/{reportId}', [NotificationController::class, 'showIncidentDetails'])
        ->whereNumber('reportId')
        ->name('notifications.incidents.show');

    Route::middleware(['role:1'])->group(function () {
        Route::get('/dashboard/citizen', [CitizenDashboardController::class, 'index'])->name('citizen.dashboard');
        Route::get('/incidents/{incidentReport}', [IncidentReportController::class, 'show'])
            ->whereNumber('incidentReport')
            ->name('incidents.show');
    });

    Route::middleware(['role:2'])->group(function () {
        Route::get('/dashboard/responder', [ResponderDashboardController::class, 'index'])->name('responder.dashboard');
        Route::get('/dashboard/responder/assigned-incidents', [ResponderDashboardController::class, 'assignedIncidents'])
            ->name('responder.assigned-incidents');
        Route::get('/dashboard/responder/field-reports', [ResponderDashboardController::class, 'fieldReports'])
            ->name('responder.field-reports');
        Route::get('/dashboard/responder/advisories', [ResponderDashboardController::class, 'advisories'])->name('responder.advisories');
        Route::post('/dashboard/responder/dispatches/{dispatchId}/resolve', [ResponderActionController::class, 'resolve'])
            ->whereNumber('dispatchId')
            ->name('responder.dispatches.resolve');
        Route::post('/dashboard/responder/dispatches/{dispatchId}/field-report', [ResponderActionController::class, 'fieldReport'])
            ->whereNumber('dispatchId')
            ->name('responder.dispatches.field-report');
        Route::get('/dashboard/responder/field-reports/{fieldReportId}/photos/{photoId}', [ResponderActionController::class, 'fieldEvidence'])
            ->whereNumber('fieldReportId')
            ->whereNumber('photoId')
            ->name('responder.field-reports.photos.show');

        // NEW ROUTES FOR HISTORY
        Route::get('/dashboard/responder/history', [ResponderDashboardController::class, 'history'])->name('responder.history');
        Route::get('/dashboard/responder/history/export', [ResponderDashboardController::class, 'exportHistory'])->name('responder.history.export');
        Route::get('/dashboard/responder/history/export/pdf', [ResponderDashboardController::class, 'exportHistoryPdf'])->name('responder.history.export.pdf');
        Route::get('/dashboard/responder/history/{dispatchId}', [ResponderDashboardController::class, 'showHistory'])
            ->whereNumber('dispatchId')
            ->name('responder.history.show');
    });

    Route::middleware(['role:3'])->group(function () {
        // Dashboard
        Route::get('/dashboard/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/export/csv', [AdminDashboardController::class, 'exportCsv'])->name('admin.export.csv');
        Route::get('/admin/export/pdf', [AdminDashboardController::class, 'exportPdf'])->name('admin.export.pdf');
        Route::get('/admin/analytics', [AnalyticsController::class, 'index'])->name('admin.analytics');

        // --- REVIEW / VALIDATION QUEUE ---
        Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
        Route::get('/review/rejected', [ReviewController::class, 'rejected'])->name('review.rejected');
        Route::get('/review/export/pdf', [ReviewController::class, 'exportPdf'])->name('review.export.pdf');
        Route::get('/review/{id}', [ReviewController::class, 'show'])->whereNumber('id')->name('review.show');
        Route::get('/review/{report}/photos/{photo}', [ReviewController::class, 'showPhoto'])->name('review.photos.show');
        Route::get('/review/field-reports/{fieldReportId}/photos/{photoId}', [ReviewController::class, 'showFieldPhoto'])
            ->whereNumber('fieldReportId')
            ->whereNumber('photoId')
            ->name('review.field-reports.photos.show');
        Route::post('/review/{id}/reject', [ReviewController::class, 'reject'])->whereNumber('id')->name('review.reject');
        Route::post('/review/{id}/approve', [ReviewController::class, 'approve'])->name('review.approve');
        Route::post('/review/archive', [ReviewController::class, 'archive'])->name('review.archive');

        // Admin routes
        Route::middleware(['role:3'])->group(function () {
            Route::get('/admin/evacuation', [EvacuationController::class, 'adminIndex'])->name('admin.evacuation');
            Route::post('/admin/evacuation', [EvacuationController::class, 'store'])->name('admin.evacuation.store');
            Route::get('/admin/action-center', [ActionCenterController::class, 'index'])->name('admin.action-center');
            Route::get('/admin/advisories', [AdvisoryController::class, 'adminIndex'])->name('admin.advisories');
            Route::post('/admin/advisories', [AdvisoryController::class, 'store'])->name('admin.advisories.store');
            Route::put('/admin/advisories/{advisoryId}', [AdvisoryController::class, 'update'])
                ->whereNumber('advisoryId')
                ->name('admin.advisories.update');
            Route::post('/admin/advisories/{advisoryId}/publish', [AdvisoryController::class, 'publish'])
                ->whereNumber('advisoryId')
                ->name('admin.advisories.publish');
            Route::post('/admin/advisories/{advisoryId}/archive', [AdvisoryController::class, 'archive'])
                ->whereNumber('advisoryId')
                ->name('admin.advisories.archive');
            Route::post('/admin/advisories/translate', [AdvisoryController::class, 'translate'])
                ->name('admin.advisories.translate');
            Route::post('/admin/dispatches', [DispatchController::class, 'assign'])->name('admin.dispatches.assign');
        });
    });

    Route::middleware(['role:4'])->group(function () {
        Route::get('/dashboard/superadmin', [SuperadminController::class, 'index'])->name('superadmin.dashboard');
        Route::get('/superadmin/users', [UserController::class, 'index'])->name('superadmin.users'); // New User Management Tab
        Route::get('/superadmin/residents', [ResidentController::class, 'index'])->name('superadmin.residents');
        Route::post('/superadmin/residents/import', [ResidentController::class, 'import'])
            ->name('superadmin.residents.import');
        Route::get('/users/{id}/national-id', [UserController::class, 'nationalId'])
            ->whereNumber('id')
            ->name('users.national-id');
        Route::get('/superadmin/audit', [SuperadminController::class, 'auditLogs'])->name('superadmin.audit'); // New Audit Log Tab
        Route::post('/users/{id}/role', [UserController::class, 'updateRole'])->name('users.updateRole');
        Route::put('/users/{id}/note', [UserController::class, 'updateNote'])
            ->whereNumber('id')
            ->name('users.note.update');
        Route::post('/users/{id}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{id}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{id}/reject', [UserController::class, 'reject'])->name('users.reject');
        Route::post('/users/{id}/archive', [UserController::class, 'destroy'])->name('users.archive');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])
            ->whereNumber('id')
            ->name('users.destroy');
        Route::get('/superadmin/teams', [TeamManagementController::class, 'index'])->name('superadmin.teams');
        Route::post('/superadmin/teams', [TeamManagementController::class, 'store'])->name('superadmin.teams.store');
        Route::put('/superadmin/teams/{teamId}', [TeamManagementController::class, 'update'])
            ->whereNumber('teamId')
            ->name('superadmin.teams.update');
        Route::post('/superadmin/teams/{teamId}/deactivate', [TeamManagementController::class, 'deactivate'])
            ->whereNumber('teamId')
            ->name('superadmin.teams.deactivate');
        Route::post('/superadmin/teams/{teamId}/members', [TeamManagementController::class, 'addMember'])
            ->whereNumber('teamId')
            ->name('superadmin.teams.members.store');
        Route::put('/superadmin/team-members/{membershipId}', [TeamManagementController::class, 'updateMember'])
            ->whereNumber('membershipId')
            ->name('superadmin.teams.members.update');
        Route::delete('/superadmin/team-members/{membershipId}', [TeamManagementController::class, 'removeMember'])
            ->whereNumber('membershipId')
            ->name('superadmin.teams.members.destroy');
    });

    // Team Leader Routes (Role 5)
    Route::middleware(['auth', 'role:5'])->group(function () {
        Route::get('/teamleader/dashboard', [TeamLeaderController::class, 'dashboard'])->name('teamleader.dashboard');
        Route::get('/teamleader/assigned-incidents', [TeamLeaderController::class, 'assignedIncidents'])
            ->name('teamleader.assigned-incidents');
        Route::get('/teamleader/operational-map', [TeamLeaderController::class, 'operationalMap'])
            ->name('teamleader.operational-map');
        Route::get('/teamleader/advisories', [TeamLeaderController::class, 'advisories'])->name('teamleader.advisories');
        Route::get('/teamleader/team', [TeamLeaderController::class, 'team'])->name('teamleader.team');
        Route::post('/teamleader/responders', [TeamLeaderController::class, 'addResponder'])
            ->name('teamleader.responders.store');
        Route::delete('/teamleader/responders/{membershipId}', [TeamLeaderController::class, 'removeResponder'])
            ->whereNumber('membershipId')
            ->name('teamleader.responders.destroy');
        Route::put('/teamleader/responders/{membershipId}', [TeamLeaderController::class, 'updateResponder'])
            ->whereNumber('membershipId')
            ->name('teamleader.responders.update');
        Route::post('/teamleader/pins', [TeamLeaderController::class, 'storeOperationalPin'])
            ->name('teamleader.pins.store');
        Route::put('/teamleader/pins/{pinId}', [TeamLeaderController::class, 'updateOperationalPin'])
            ->whereNumber('pinId')
            ->name('teamleader.pins.update');
        Route::delete('/teamleader/pins/{pinId}', [TeamLeaderController::class, 'destroyOperationalPin'])
            ->whereNumber('pinId')
            ->name('teamleader.pins.destroy');
        Route::get('/teamleader/history/{dispatchId}', [ResponderDashboardController::class, 'showHistory'])
            ->whereNumber('dispatchId')
            ->name('teamleader.history.show');
        Route::get('/teamleader/field-reports/{fieldReportId}/photos/{photoId}', [ResponderActionController::class, 'fieldEvidence'])
            ->whereNumber('fieldReportId')
            ->whereNumber('photoId')
            ->name('teamleader.field-reports.photos.show');
    });
});
