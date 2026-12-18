<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Carbon\Carbon;

class SuperadminController extends Controller
{
    public function index()
    {
        $recentUsers = User::orderBy('created_at', 'desc')->take(5)->get();
        $totalUsers = User::count();

        $recentLogs = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.actor_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as actor_name')
            ->orderBy('audit_logs.created_at', 'desc')
            ->take(5)
            ->get();

        // Points to resources/views/dashboard/superadmin/dashboard.blade.php
        return view('dashboard.superadmin.dashboard', compact('recentUsers', 'totalUsers', 'recentLogs'));
    }

    public function auditLogs()
    {
        $allLogs = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.actor_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as actor_name')
            ->orderBy('audit_logs.created_at', 'desc')
            ->get();

        // Points to resources/views/dashboard/superadmin/audit.blade.php
        return view('dashboard.superadmin.audit', compact('allLogs'));
    }
}