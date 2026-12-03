<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One District Jurisdiction row of a lease application (Step 1):
 * district, village, survey number, patta, lease year and hectares.
 */
class LeaseLandParcel extends Model
{
    protected $table = 'lease_application_land_parcels';

    protected $fillable = [
        'lease_application_id',
        'district_id',
        'taluk',
        'village',
        'survey_number',
        'patta',
        'land_type',
        'lease_year',
        'hectares',
        'sort_order',
    ];

    protected $casts = [
        'lease_year' => 'integer',
        'sort_order' => 'integer',
    ];

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
