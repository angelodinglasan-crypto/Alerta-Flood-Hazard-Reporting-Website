<?php

namespace App\Http\Controllers;

use App\Models\IncidentReport;
use App\Models\OperationalPin;

class MapController extends Controller
{
    public function index()
    {
        $incidents = IncidentReport::query()
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->select([
                'incident_reports.id',
                'incident_reports.latitude',
                'incident_reports.longitude',
                'incident_reports.description',
                'incident_reports.severity_id',
                'severity_levels.name_en as severity_name',
                'severity_levels.map_color as severity_color',
            ])
            ->where('incident_reports.publish_state', 'published')
            ->where('incident_reports.current_status_id', '!=', 4)
            ->get();

        $cleanIncidents = $incidents->map(function ($incident) {
            return [
                'id' => $incident->id,
                'latitude' => $incident->latitude,
                'longitude' => $incident->longitude,
                'description' => mb_convert_encoding($incident->description, 'UTF-8', 'UTF-8'),
                'severity_id' => $incident->severity_id,
                'severity_name' => $incident->severity_name
                    ? __($incident->severity_name)
                    : __('Unknown severity'),
                'severity_color' => $incident->severity_color,
            ];
        });

        $pinnedHazards = OperationalPin::query()
            ->forMap()
            ->where('operational_pins.pin_type', 'hazard')
            ->where('incident_reports.publish_state', 'published')
            ->where('incident_reports.current_status_id', '!=', 4)
            ->whereNull('incident_reports.deleted_at')
            ->select(
                'operational_pins.id',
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

        return view('map.index', [
            'incidents' => $cleanIncidents,
            'pinnedHazards' => $pinnedHazards,
        ]);
    }
}
