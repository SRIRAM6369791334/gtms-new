<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NabetNcRecord extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_nc_records';

    public const STATUS_OPEN = 'open';
    public const STATUS_REPLY_SUBMITTED = 'reply_submitted';
    public const STATUS_VERIFIED = 'verified';

    protected $fillable = [
        'nabet_application_id',
        'nc_code',
        'title',
        'description',
        'status',
        'raised_date',
        'replied_date',
        'verified_date',
    ];

    protected $casts = [
        'raised_date'   => 'date',
        'replied_date'  => 'date',
        'verified_date' => 'date',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function ncDocuments(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nc_record_id')->where('section', NabetDocument::SECTION_NC_DOC);
    }

    public function replyDocuments(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nc_record_id')->where('section', NabetDocument::SECTION_NC_REPLY);
    }
}
