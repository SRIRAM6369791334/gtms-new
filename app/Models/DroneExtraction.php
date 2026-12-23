<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One extracted or dumped mineral row of a drone survey (Step 3): mineral, volume m³, bulk density, weight MT. */
class DroneExtraction extends Model
{
    protected $table = 'drone_survey_extractions';

    protected $fillable = ['drone_survey_id', 'material_type', 'mineral_name', 'volume_cbm', 'bulk_density', 'volume_mt', 'sort_order'];

    protected $casts = [
        'volume_cbm'   => 'decimal:3',
        'bulk_density' => 'decimal:4',
        'volume_mt'    => 'decimal:3',
    ];

    public function droneSurvey(): BelongsTo
    {
        return $this->belongsTo(DroneSurvey::class);
    }
}
