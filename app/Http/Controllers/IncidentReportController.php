<?php

namespace App\Http\Controllers;

use App\Models\IncidentReport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncidentReportController extends Controller
{
    public function index(): View
    {
        $reports = IncidentReport::query()
            ->select(['id', 'description', 'latitude', 'longitude', 'publish_state', 'reported_at', 'created_at'])
            ->where('publish_state', 'published')
            ->orderByDesc('created_at')
            ->simplePaginate(25);

        return view('incidents.index', compact('reports'));
    }

    public function show(IncidentReport $incidentReport): View
    {
        abort_unless(
            (int) $incidentReport->reporter_id === (int) Auth::id(),
            404,
        );

        $incidentReport->load([
            'hazardType',
            'submittedSeverity',
            'dangerLevel',
        ]);

        $status = DB::table('report_statuses')
            ->where('id', $incidentReport->current_status_id)
            ->first(['name_en', 'name_fil']);

        $fieldReports = DB::table('responder_field_reports')
            ->where('incident_report_id', $incidentReport->id)
            ->orderByDesc('created_at')
            ->get([
                'actual_conditions',
                'affected_individuals',
                'evacuation_required',
                'medical_assistance_required',
                'other_observations',
                'operation_status',
                'created_at',
            ]);

        return view('incidents.show', compact(
            'incidentReport',
            'status',
            'fieldReports',
        ));
    }
}
