<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NabetDocument extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_documents';

    public const SECTION_APPLICATION = 'application_doc';
    public const SECTION_NC_DOC = 'nc_doc';
    public const SECTION_NC_REPLY = 'nc_reply';
    public const SECTION_REPOSITORY = 'repository';
    public const SECTION_INVOICE_DOC = 'invoice_doc';
    public const SECTION_RESULT = 'result_certificate';

    protected $fillable = [
        'nabet_application_id',
        'section',
        'category_key',
        'repository_folder_id',
        'nc_record_id',
        'nabet_employee_id',
        'document_title',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'scrutiny_status',
        'scrutiny_remarks',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function repositoryFolder(): BelongsTo
    {
        return $this->belongsTo(NabetRepositoryFolder::class, 'repository_folder_id');
    }

    public function ncRecord(): BelongsTo
    {
        return $this->belongsTo(NabetNcRecord::class, 'nc_record_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(NabetEmployee::class, 'nabet_employee_id');
    }
}
