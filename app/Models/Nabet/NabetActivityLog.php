<?php

namespace App\Models\Nabet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NabetActivityLog extends Model
{
    protected $table = 'nabet_activity_logs';

    protected $fillable = [
        'nabet_application_id',
        'action',
        'title',
        'details',
        'performed_by',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
