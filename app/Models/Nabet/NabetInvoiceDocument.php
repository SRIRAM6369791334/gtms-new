<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NabetInvoiceDocument extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_invoice_documents';

    protected $fillable = [
        'nabet_invoice_id',
        'document_title',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(NabetInvoice::class, 'nabet_invoice_id');
    }
}
