<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Extra documents of an EC Certificate ("Add Document" on wizard step 2).
 * The signed certificate itself stays in ec_certificates.certificate_file.
 */
class EcCertificateDocument extends Model
{
    protected $fillable = [
        'ec_certificate_id',
        'document_name',
        'is_mandatory',
        'is_custom',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'status',
        'uploaded_by',
        'uploaded_at',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'is_custom'    => 'boolean',
        'file_size'    => 'integer',
        'uploaded_at'  => 'datetime',
    ];

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(EcCertificate::class, 'ec_certificate_id');
    }

    public function hasFile(): bool
    {
        return $this->file_path && is_file(public_path($this->file_path));
    }

    public function publicUrl(): ?string
    {
        return $this->hasFile() ? asset($this->file_path) : null;
    }

    public static function deleteStoredFile(?string $filePath): void
    {
        if ($filePath && is_file(public_path($filePath))) {
            @unlink(public_path($filePath));
        }
    }
}
