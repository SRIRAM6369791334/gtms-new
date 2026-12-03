<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NabetAssessmentRecord extends Model
{
    protected $table = 'nabet_assessment_records';

    protected $fillable = [
        'nabet_application_id',
        'record_type',
        'serial_number',
        'label',
        'status',
        'remarks',
    ];

    protected $casts = [
        'serial_number' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }
}
