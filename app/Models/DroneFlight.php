<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One flight of a drone survey (Step 2): date, pilot, aircraft, altitude and GSD. */
class DroneFlight extends Model
{
    protected $table = 'drone_survey_flights';

    protected $fillable = [
        'drone_survey_id', 'flight_date', 'drone_pilot_name', 'pilot_rpc_no', 'drone_uin_no',
        'drone_model', 'altitude_meters', 'gsd_cm_px', 'sort_order',
    ];

    protected $casts = [
        'flight_date'     => 'date',
        'altitude_meters' => 'decimal:2',
        'gsd_cm_px'       => 'decimal:2',
    ];

    public function droneSurvey(): BelongsTo
    {
        return $this->belongsTo(DroneSurvey::class);
    }
}
