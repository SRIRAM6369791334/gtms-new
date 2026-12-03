<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One District Jurisdiction row of a PPT application (Step 2):
 * district, village, survey number, patta, lease year and hectares.
 */
class PptLandParcel extends Model
{
    protected $table = 'ppt_application_land_parcels';

    protected $fillable = [
        'ppt_application_id', 'district_id', 'taluk', 'village', 'survey_number', 'patta', 'land_type', 'lease_year', 'hectares', 'sort_order',
    ];

    protected $casts = [
        'lease_year' => 'integer',
        'sort_order' => 'integer',
    ];

    public function pptApplication(): BelongsTo
    {
        return $this->belongsTo(PptApplication::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
