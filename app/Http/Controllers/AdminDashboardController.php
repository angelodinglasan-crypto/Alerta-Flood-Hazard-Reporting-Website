<?php

namespace App\Http\Controllers;

use App\Models\IncidentReport;
use App\Models\OperationalPin;
use App\Support\SimplePdf;
use App\TeamDeploymentStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(TeamDeploymentStatus $teamDeploymentStatus): View
    {
        // Chart 1: Incidents per Category (Bar Chart)
        $incidentsByCategory = IncidentReport::select('hazard_type_id', DB::raw('count(*) as total'))
            ->groupBy('hazard_type_id')
            ->get();

        // Chart 2: Incidents per Year (Line Chart)
        $incidentsByYear = IncidentReport::select(DB::raw('YEAR(created_at) as year'), DB::raw('count(*) as total'))
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->take(5)
            ->get();

        $deploymentStats = $teamDeploymentStatus->dashboardStats();

        $hazards = IncidentReport::query()
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->select(
                'incident_reports.id',
                'incident_reports.description',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.severity_id',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
            )
            ->where('incident_reports.publish_state', 'published')
            ->where('incident_reports.current_status_id', '!=', 4)
            ->whereNotNull('incident_reports.latitude')
            ->whereNotNull('incident_reports.longitude')
            ->get();

        $pinnedHazards = OperationalPin::query()
            ->forMap()
            ->where('operational_pins.pin_type', 'hazard')
            ->select(
                'operational_pins.id',
                'operational_pins.title',
                'operational_pins.description',
                'operational_pins.latitude',
                'operational_pins.longitude',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
            )
            ->get()
            ->each(function (object $pin): void {
                $pin->severity_name = $pin->severity_name
                    ? __($pin->severity_name)
                    : __('Unknown severity');
            });

        $evacuationCenters = DB::table('evacuation_sites')
            ->select('id', 'name', 'address', 'latitude', 'longitude', 'status')
            ->whereNull('deleted_at')
            ->get();

        $reportStats = [
            'total' => IncidentReport::withTrashed()->count(),
            'pending' => IncidentReport::where('publish_state', 'pending_review')->whereNull('deleted_at')->count(),
            'approved' => IncidentReport::where('publish_state', 'published')->whereNull('deleted_at')->count(),
            'rejected' => IncidentReport::where('publish_state', 'hidden')->whereNull('deleted_at')->count(),
            'ongoing' => IncidentReport::where('publish_state', 'published')
                ->whereIn('current_status_id', [2, 3])
                ->whereNull('deleted_at')
                ->count(),
            'resolved' => IncidentReport::where('publish_state', 'published')
                ->where('current_status_id', 4)
                ->whereNull('deleted_at')
                ->count(),
        ];

        $pendingReports = IncidentReport::where('publish_state', 'pending_review')
            ->whereNull('deleted_at')
            ->orderByDesc('reported_at')
            ->limit(8)
            ->get();

        return view('dashboard.admin.dashboard', compact(
            'incidentsByCategory',
            'incidentsByYear',
            'deploymentStats',
            'hazards',
            'pinnedHazards',
            'evacuationCenters',
            'reportStats',
            'pendingReports'
        ));
    }

    public function exportCsv(): StreamedResponse
    {
        $reports = IncidentReport::query()
            ->select(['id', 'description', 'severity_id', 'publish_state', 'reported_at'])
            ->orderBy('id')
            ->cursor();
        $now = now('Asia/Manila');
        $generatedBy = Auth::user()?->name ?? 'System';

        $callback = function () use ($reports, $now, $generatedBy): void {
            $file = fopen('php://output', 'wb');

            if ($file === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                if (fwrite($file, "\xEF\xBB\xBF") !== 3) {
                    throw new \RuntimeException('Unable to write the CSV UTF-8 marker.');
                }

                $row = function (array $cells) use ($file): void {
                    if (fputcsv($file, array_map([$this, 'safeCsvCell'], $cells), ',', '"', '') === false) {
                        throw new \RuntimeException('Unable to write a CSV row.');
                    }
                };

                $row(['ALERTA - FLOOD HAZARD REPORTING SYSTEM']);
                $row(['Barangay Bucayao, Calapan City, Oriental Mindoro']);
                $row(['Administrator Incident Report Summary']);
                $row(['Generated:', $now->format('F j, Y g:i A')]);
                $row(['Generated by:', $generatedBy]);
                $row([]);
                $row(['No.', 'Report ID', 'Date Reported', 'Description', 'Severity Level ID', 'Review Status']);

                $count = 0;
                foreach ($reports as $report) {
                    $row([
                        ++$count,
                        $report->id,
                        $report->reported_at?->timezone('Asia/Manila')->format('Y-m-d H:i'),
                        $report->description,
                        $report->severity_id,
                        $report->publish_state,
                    ]);
                }

                $row([]);
                $row(['Total Reports:', $count]);
                $row(['Prepared by:', $generatedBy]);
                $row(['Noted by:', '____________________']);
                $row(['*** End of Report ***']);
            } finally {
                fclose($file);
            }
        };

        $filename = 'ALERTA_Flood_Reports_'.$now->format('Y-m-d_His').'.csv';

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(SimplePdf $pdf): StreamedResponse
    {
        $reports = IncidentReport::query()
            ->select(['id', 'description', 'severity_id', 'publish_state', 'reported_at'])
            ->orderBy('id')
            ->cursor();
        $now = now('Asia/Manila');
        $generatedBy = Auth::user()?->name ?? 'System';
        $rows = [];
        $count = 0;

        foreach ($reports as $report) {
            $rows[] = [
                ++$count,
                'AL-'.str_pad((string) $report->id, 4, '0', STR_PAD_LEFT),
                $report->reported_at?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? 'N/A',
                $report->description ?? '',
                $report->severity_id ?? 'N/A',
                $report->publish_state,
            ];
        }

        $content = $pdf->generateTable(
            __('Administrator Incident Report Summary'),
            __('Barangay Bucayao, Calapan City, Oriental Mindoro'),
            [
                'Generated '.$now->format('F j, Y g:i A').' (Asia/Manila)',
                __('Prepared by').': '.$generatedBy,
            ],
            [
                ['label' => __('No.'), 'width' => 31],
                ['label' => __('Report ID'), 'width' => 55],
                ['label' => __('Date Reported'), 'width' => 72],
                ['label' => __('Description'), 'width' => 220],
                ['label' => __('Severity Level ID'), 'width' => 65],
                ['label' => __('Review Status'), 'width' => 72],
            ],
            $rows,
        );

        $filename = 'ALERTA_Flood_Reports_'.$now->format('Y-m-d_His').'.pdf';

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function safeCsvCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
