<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EcComplianceDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ec_compliance_documents';

    protected $fillable = [
        'ec_compliance_id',
        'folder_category',
        'document_field_id',
        'document_name',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'is_mandatory',
        'is_custom',
        'status',
        'review_note',
        'uploaded_by',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'is_custom'    => 'boolean',
        'file_size'    => 'integer',
    ];

    /** Document master folder (module "ec_compliance") => folder_category enum. */
    public const CATEGORY_BY_FOLDER = [
        'Documents'            => 'documents',
        'Site Analysis (NABL)' => 'site_analysis',
        'Report Preparation'   => 'report',
        'Parivesh Upload'      => 'parivesh_upload',
    ];

    public function hasFile(): bool
    {
        return self::absolutePathFor($this->file_path) !== null;
    }

    /**
     * Full path of the stored file. New files live under public/uploads/...;
     * older ones were saved on the "public" storage disk (storage/app/public).
     */
    public static function absolutePathFor(?string $filePath): ?string
    {
        if (!$filePath) return null;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) return $p;
        }
        return null;
    }

    public function publicUrl(): ?string
    {
        if (!$this->file_path) return null;
        if (is_file(public_path($this->file_path))) {
            return asset($this->file_path);
        }
        return route('ec-compliance.documents.download', $this->id) . '?inline=1';
    }

    public static function deleteStoredFile(?string $filePath): void
    {
        if (!$filePath) return;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) @unlink($p);
        }
    }

    public function compliance(): BelongsTo
    {
        return $this->belongsTo(EcCompliance::class, 'ec_compliance_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
