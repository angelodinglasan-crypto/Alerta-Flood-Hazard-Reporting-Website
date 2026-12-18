<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResponderFieldReportPhoto extends Model
{
    protected $guarded = [];

    public function fieldReport(): BelongsTo
    {
        return $this->belongsTo(ResponderFieldReport::class, 'field_report_id');
    }
}
