<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResponderFieldReport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'affected_individuals' => 'integer',
            'evacuation_required' => 'boolean',
            'medical_assistance_required' => 'boolean',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ResponderFieldReportPhoto::class, 'field_report_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(IncidentReport::class, 'incident_report_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responder_id');
    }

    public function hazardType(): BelongsTo
    {
        return $this->belongsTo(HazardType::class, 'confirmed_hazard_type_id');
    }

    public function severity(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class, 'verified_severity_id');
    }
}
