<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncidentReport extends Model
{
    use SoftDeletes;

    protected $table = 'incident_reports';

    // Add this line to allow all columns to be updated
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'survey_responses' => 'array',
            'reported_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class, 'report_id');
    }

    public function hazardType(): BelongsTo
    {
        return $this->belongsTo(HazardType::class, 'hazard_type_id');
    }

    public function submittedSeverity(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class, 'submitted_severity_id');
    }

    public function recommendedDangerLevel(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class, 'recommended_danger_level_id');
    }

    public function dangerLevel(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class, 'danger_level_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
