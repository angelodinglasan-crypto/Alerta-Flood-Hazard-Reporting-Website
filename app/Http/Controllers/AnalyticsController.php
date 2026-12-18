<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $selectedMonth = $validated['month'] ?? null;

        if ($dateFrom !== null && $dateTo !== null && $dateTo < $dateFrom) {
            throw ValidationException::withMessages([
                'date_to' => __('The end date must be on or after the start date.'),
            ]);
        }

        $reports = $this->filteredReports($dateFrom, $dateTo);
        $summaryStats = $this->summaryStats($reports);

        $barangayStats = $this->barangayDistribution($reports);
        $hazardStats = $this->distribution($reports, 'hazard_types', 'hazard_type_id', $this->localizedNameColumn());
        $severityStats = $this->distribution($reports, 'severity_levels', 'severity_id', $this->localizedNameColumn());
        $dangerStats = $this->distribution($reports, 'severity_levels', 'danger_level_id', $this->localizedNameColumn());
        $statusStats = $this->statusDistribution($reports);
        $teamStats = $this->teamDistribution($reports);
        $teamPerformance = $this->teamPerformance($reports);

        $chartDimensions = [
            'barangay' => $this->chartDimension(__('Barangay'), $barangayStats),
            'hazard' => $this->chartDimension(__('Hazard Type'), $hazardStats),
            'severity' => $this->chartDimension(__('Severity Level'), $severityStats),
            'danger' => $this->chartDimension(__('Danger Level'), $dangerStats),
            'status' => $this->chartDimension(__('Incident Status'), $statusStats),
            'team' => $this->chartDimension(__('Responder Team'), $teamStats),
        ];

        $monthExpression = $this->monthExpression();
        $monthlyDistribution = $this->monthlyDistribution($reports, $monthExpression, $dateFrom, $dateTo);
        $monthlySeverity = $this->monthlyDimensionDistribution(
            $reports,
            $monthExpression,
            'severity_id',
            $this->localizedNameColumn(),
        );
        $monthlyDanger = $this->monthlyDimensionDistribution(
            $reports,
            $monthExpression,
            'danger_level_id',
            $this->localizedNameColumn(),
        );
        $showSampleHistory = $dateFrom === null && $dateTo === null;
        $monthlyChartMonths = $monthlyDistribution->pluck('month')->values();
        $sampleMonthlyHistory = [
            'incidents' => [],
            'severity' => [],
            'danger' => [],
        ];
        $sampleChartDimensions = [
            'barangay' => [],
            'hazard' => [],
            'severity' => [],
            'danger' => [],
            'status' => [],
            'team' => [],
        ];

        if ($showSampleHistory) {
            $latestMonth = $monthlyDistribution->last()?->month;
            $chartEnd = $latestMonth !== null
                ? CarbonImmutable::parse($latestMonth.'-01')->startOfMonth()
                : CarbonImmutable::now()->startOfMonth();
            $sampleChartMonths = collect();
            $sampleIncidentTotals = [2, 3, 1, 4, 5, 2, 6, 4, 7, 5, 8, 6];
            $sampleSeverityTotals = [
                __('Low') => [1, 2, 1, 2, 3, 1, 3, 2, 3, 2, 3, 2],
                __('Moderate') => [1, 1, 0, 1, 1, 1, 2, 1, 2, 2, 3, 2],
                __('High') => [0, 0, 0, 1, 1, 0, 1, 1, 2, 1, 2, 2],
            ];
            $sampleDangerTotals = [
                __('Low') => [2, 2, 1, 3, 3, 2, 4, 2, 4, 3, 5, 3],
                __('Moderate') => [0, 1, 0, 1, 2, 0, 1, 1, 2, 1, 1, 2],
                __('High') => [0, 0, 0, 0, 0, 0, 1, 1, 1, 1, 2, 1],
            ];
            $sampleDimensionCategories = [
                'barangay' => ['Bucayao', 'Biga', 'Ilaya (Pob.)'],
                'hazard' => [__('Flooding'), __('Landslide'), __('Typhoon')],
                'status' => [__('Reported'), __('Responding'), __('Resolved')],
                'team' => ['North Response Team', 'South Response Team'],
            ];

            for ($monthOffset = 11; $monthOffset >= 0; $monthOffset--) {
                $month = $chartEnd->subMonths($monthOffset)->format('Y-m');
                $monthIndex = 11 - $monthOffset;
                $sampleChartMonths->push($month);
                $sampleMonthlyHistory['incidents'][] = [
                    'month' => $month,
                    'total' => $sampleIncidentTotals[$monthIndex],
                ];

                foreach ($sampleDimensionCategories as $dimension => $categories) {
                    $sampleChartDimensions[$dimension] = array_merge(
                        $sampleChartDimensions[$dimension],
                        $this->distributeSampleIncidents(
                            $month,
                            $sampleIncidentTotals[$monthIndex],
                            $categories,
                            $monthIndex,
                        ),
                    );
                }

                foreach ($sampleSeverityTotals as $label => $totals) {
                    $sampleRow = [
                        'month' => $month,
                        'label' => $label,
                        'total' => $totals[$monthIndex],
                    ];
                    $sampleMonthlyHistory['severity'][] = $sampleRow;
                    $sampleChartDimensions['severity'][] = $sampleRow;
                }

                foreach ($sampleDangerTotals as $label => $totals) {
                    $sampleRow = [
                        'month' => $month,
                        'label' => $label,
                        'total' => $totals[$monthIndex],
                    ];
                    $sampleMonthlyHistory['danger'][] = $sampleRow;
                    $sampleChartDimensions['danger'][] = $sampleRow;
                }
            }

            $monthlyChartMonths = $monthlyChartMonths
                ->merge($sampleChartMonths)
                ->unique()
                ->sort()
                ->values();
        }

        $monthlyChartMonthOptions = $monthlyChartMonths;

        if ($selectedMonth !== null && ! $monthlyChartMonthOptions->contains($selectedMonth)) {
            throw ValidationException::withMessages([
                'month' => __('The selected month is not available in the current date range.'),
            ]);
        }

        if ($selectedMonth !== null) {
            $trendMonths = $monthlyChartMonthOptions
                ->filter(static fn (string $month): bool => $month <= $selectedMonth)
                ->values();
            $monthlyChartMonths = $trendMonths
                ->slice(max(0, $trendMonths->count() - 12))
                ->values();
            $trendMonthValues = $monthlyChartMonths->all();
            $monthlyDistribution = $monthlyDistribution
                ->whereIn('month', $trendMonthValues)
                ->values();
            $monthlySeverity = $monthlySeverity
                ->whereIn('month', $trendMonthValues)
                ->values();
            $monthlyDanger = $monthlyDanger
                ->whereIn('month', $trendMonthValues)
                ->values();

            foreach ($sampleMonthlyHistory as $dimension => $rows) {
                $sampleMonthlyHistory[$dimension] = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => in_array($row['month'], $trendMonthValues, true),
                ));
            }

            foreach ($sampleChartDimensions as $dimension => $rows) {
                $sampleChartDimensions[$dimension] = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => $row['month'] === $selectedMonth,
                ));
            }

            $selectedMonthStart = CarbonImmutable::parse($selectedMonth.'-01')->startOfMonth();
            $selectedMonthReports = (clone $reports)
                ->where('incident_reports.reported_at', '>=', $selectedMonthStart->toDateString().' 00:00:00')
                ->where(
                    'incident_reports.reported_at',
                    '<',
                    $selectedMonthStart->addMonth()->toDateString().' 00:00:00',
                );
            $selectedDimensionRows = [
                'barangay' => $this->barangayDistribution($selectedMonthReports),
                'hazard' => $this->distribution(
                    $selectedMonthReports,
                    'hazard_types',
                    'hazard_type_id',
                    $this->localizedNameColumn(),
                ),
                'severity' => $this->distribution(
                    $selectedMonthReports,
                    'severity_levels',
                    'severity_id',
                    $this->localizedNameColumn(),
                ),
                'danger' => $this->distribution(
                    $selectedMonthReports,
                    'severity_levels',
                    'danger_level_id',
                    $this->localizedNameColumn(),
                ),
                'status' => $this->statusDistribution($selectedMonthReports),
                'team' => $this->teamDistribution($selectedMonthReports),
            ];

            foreach ($selectedDimensionRows as $dimension => $rows) {
                $selectedChartDimension = $this->chartDimension($chartDimensions[$dimension]['label'], $rows);

                foreach ($sampleChartDimensions[$dimension] as $sampleRow) {
                    if ($sampleRow['total'] === 0) {
                        continue;
                    }

                    $selectedChartDimension['labels'][] = __('Sample').': '.$sampleRow['label'];
                    $selectedChartDimension['values'][] = $sampleRow['total'];
                }

                if ($selectedChartDimension['values'] === []) {
                    $selectedChartDimension['labels'][] = __('No data');
                    $selectedChartDimension['values'][] = 0;
                }

                $chartDimensions[$dimension] = $selectedChartDimension;
            }
        }

        return view('analytics.index', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedMonth' => $selectedMonth,
            'summaryStats' => $summaryStats,
            'chartDimensions' => $chartDimensions,
            'monthlyDistribution' => $monthlyDistribution,
            'monthlyChartMonths' => $monthlyChartMonths,
            'monthlyChartMonthOptions' => $monthlyChartMonthOptions,
            'monthlySeverity' => $monthlySeverity,
            'monthlyDanger' => $monthlyDanger,
            'sampleMonthlyHistory' => $sampleMonthlyHistory,
            'sampleChartDimensions' => $sampleChartDimensions,
            'showSampleHistory' => $showSampleHistory,
            'barangayStats' => $barangayStats,
            'teamPerformance' => $teamPerformance,
            'topHazard' => $hazardStats->first(),
            'topBarangay' => $barangayStats->first(),
            'topTeam' => $teamPerformance->first(),
        ]);
    }

    private function filteredReports(?string $dateFrom, ?string $dateTo): Builder
    {
        $query = DB::table('incident_reports');

        if ($dateFrom !== null) {
            $query->where('incident_reports.reported_at', '>=', $dateFrom.' 00:00:00');
        }

        if ($dateTo !== null) {
            $query->where(
                'incident_reports.reported_at',
                '<',
                CarbonImmutable::parse($dateTo)->addDay()->toDateString().' 00:00:00',
            );
        }

        return $query;
    }

    /**
     * @return array{total:int, pending:int, approved:int, rejected:int, ongoing:int, resolved:int}
     */
    private function summaryStats(Builder $reports): array
    {
        $stats = (clone $reports)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL AND publish_state = 'pending_review' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL AND publish_state = 'published' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL AND publish_state = 'hidden' THEN 1 ELSE 0 END) as rejected")
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL AND publish_state = 'published' AND current_status_id IN (2, 3) THEN 1 ELSE 0 END) as ongoing")
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL AND publish_state = 'published' AND current_status_id = 4 THEN 1 ELSE 0 END) as resolved")
            ->first();

        return [
            'total' => (int) $stats->total,
            'pending' => (int) $stats->pending,
            'approved' => (int) $stats->approved,
            'rejected' => (int) $stats->rejected,
            'ongoing' => (int) $stats->ongoing,
            'resolved' => (int) $stats->resolved,
        ];
    }

    private function barangayDistribution(Builder $reports): Collection
    {
        return (clone $reports)
            ->leftJoin('users as reporters', 'reporters.id', '=', 'incident_reports.reporter_id')
            ->selectRaw(
                'COALESCE(NULLIF(TRIM(reporters.barangay), \'\'), ?) as label, COUNT(incident_reports.id) as total',
                [__('Unknown')],
            )
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
    }

    private function distribution(
        Builder $reports,
        string $table,
        string $foreignKey,
        string $nameColumn,
    ): Collection {
        return (clone $reports)
            ->leftJoin($table.' as dimension', 'dimension.id', '=', 'incident_reports.'.$foreignKey)
            ->selectRaw(
                "COALESCE(NULLIF(dimension.{$nameColumn}, ''), ?) as label, COUNT(incident_reports.id) as total",
                [__('Unknown')],
            )
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
    }

    private function statusDistribution(Builder $reports): Collection
    {
        $nameColumn = $this->localizedNameColumn();

        return (clone $reports)
            ->leftJoin('report_statuses', 'report_statuses.id', '=', 'incident_reports.current_status_id')
            ->selectRaw(
                "CASE
                    WHEN incident_reports.publish_state = 'pending_review' THEN ?
                    WHEN incident_reports.publish_state = 'hidden' THEN ?
                    ELSE COALESCE(NULLIF(report_statuses.{$nameColumn}, ''), ?)
                END as label,
                COUNT(incident_reports.id) as total",
                [__('Pending'), __('Rejected'), __('Approved')],
            )
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
    }

    private function teamDistribution(Builder $reports): Collection
    {
        return (clone $reports)
            ->leftJoin('dispatches', 'dispatches.report_id', '=', 'incident_reports.id')
            ->leftJoin('responder_teams', 'responder_teams.id', '=', 'dispatches.team_id')
            ->selectRaw(
                'COALESCE(responder_teams.name, ?) as label, COUNT(DISTINCT incident_reports.id) as total',
                [__('Unassigned')],
            )
            ->groupBy('responder_teams.id', 'responder_teams.name')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
    }

    private function teamPerformance(Builder $reports): Collection
    {
        return (clone $reports)
            ->join('dispatches', 'dispatches.report_id', '=', 'incident_reports.id')
            ->join('responder_teams', 'responder_teams.id', '=', 'dispatches.team_id')
            ->select('responder_teams.id', 'responder_teams.name')
            ->selectRaw('COUNT(DISTINCT incident_reports.id) as incidents')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN dispatches.resolved_at IS NOT NULL THEN incident_reports.id END) as resolved',
            )
            ->groupBy('responder_teams.id', 'responder_teams.name')
            ->orderByDesc('incidents')
            ->orderBy('responder_teams.name')
            ->get();
    }

    /**
     * @return array{label:string, labels:list<string>, values:list<int>}
     */
    private function chartDimension(string $label, Collection $rows): array
    {
        return [
            'label' => $label,
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('total')->map(fn (mixed $total): int => (int) $total)->all(),
        ];
    }

    /**
     * @param  list<string>  $categories
     * @return list<array{month:string, label:string, total:int}>
     */
    private function distributeSampleIncidents(
        string $month,
        int $total,
        array $categories,
        int $offset,
    ): array {
        $counts = array_fill_keys($categories, 0);

        for ($reportIndex = 0; $reportIndex < $total; $reportIndex++) {
            $category = $categories[($reportIndex + $offset) % count($categories)];
            $counts[$category]++;
        }

        $rows = [];
        foreach ($counts as $label => $count) {
            if ($count === 0) {
                continue;
            }

            $rows[] = [
                'month' => $month,
                'label' => $label,
                'total' => $count,
            ];
        }

        return $rows;
    }

    private function monthlyDistribution(
        Builder $reports,
        string $monthExpression,
        ?string $dateFrom,
        ?string $dateTo,
    ): Collection {
        $counts = (clone $reports)
            ->selectRaw("{$monthExpression} as month, COUNT(incident_reports.id) as total")
            ->groupByRaw($monthExpression)
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        if ($counts->isEmpty() && ($dateFrom === null || $dateTo === null)) {
            return collect();
        }

        $start = CarbonImmutable::parse($dateFrom ?? $counts->keys()->first().'-01')->startOfMonth();
        $end = CarbonImmutable::parse($dateTo ?? $counts->keys()->last().'-01')->startOfMonth();
        $months = collect();

        for ($month = $start; $month->lessThanOrEqualTo($end); $month = $month->addMonth()) {
            $monthKey = $month->format('Y-m');
            $months->push((object) [
                'month' => $monthKey,
                'total' => (int) ($counts->get($monthKey)->total ?? 0),
            ]);
        }

        return $months;
    }

    private function monthlyDimensionDistribution(
        Builder $reports,
        string $monthExpression,
        string $foreignKey,
        string $nameColumn,
    ): Collection {
        return (clone $reports)
            ->leftJoin('severity_levels as dimension', 'dimension.id', '=', 'incident_reports.'.$foreignKey)
            ->selectRaw(
                "{$monthExpression} as month, COALESCE(NULLIF(dimension.{$nameColumn}, ''), ?) as label, COUNT(incident_reports.id) as total",
                [__('Unknown')],
            )
            ->groupByRaw($monthExpression)
            ->groupBy('label')
            ->orderBy('month')
            ->orderBy('label')
            ->get();
    }

    private function monthExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', incident_reports.reported_at)"
            : "DATE_FORMAT(incident_reports.reported_at, '%Y-%m')";
    }

    private function localizedNameColumn(): string
    {
        return app()->getLocale() === 'fil' ? 'name_fil' : 'name_en';
    }
}
