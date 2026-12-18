<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\IncidentReport;
use Illuminate\Support\Facades\DB;

class CitizenDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // 1. Get the user's own reports
        $myReports = IncidentReport::where('reporter_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // 2. Get Current Situation Stats (from the whole system)
        $activeIncidents = IncidentReport::where('current_status_id', '!=', 4)->where('publish_state', 'published')->count();
        $underReview = IncidentReport::where('publish_state', 'pending_review')->count();
        $resolvedToday = IncidentReport::where('current_status_id', 4)
            ->whereDate('updated_at', now()->today())
            ->count();

        // 3. Get Recent Community Reports (latest 3 published reports)
        $recentReports = IncidentReport::where('publish_state', 'published')
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        return view('dashboard.citizen.dashboard', compact(
            'myReports', 
            'activeIncidents', 
            'underReview', 
            'resolvedToday', 
            'recentReports'
        ));
    }
}