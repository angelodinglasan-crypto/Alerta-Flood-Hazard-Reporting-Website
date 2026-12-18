<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalPin extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function scopeForMap(Builder $query): Builder
    {
        return $query
            ->leftJoin('incident_reports', 'operational_pins.incident_report_id', '=', 'incident_reports.id')
            ->leftJoin('severity_levels', 'incident_reports.severity_id', '=', 'severity_levels.id')
            ->where('operational_pins.status', 'active');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ResponderTeam::class, 'team_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(IncidentReport::class, 'incident_report_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
