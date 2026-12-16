<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NabetEmployee extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_employees';

    protected $fillable = [
        'nabet_application_id',
        'employee_name',
        'designation',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_employee_id');
    }
}
