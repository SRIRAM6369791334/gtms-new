<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PptDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ppt_documents';

    public const B2_FINAL_DOC_NAME = 'Environmental Clearance';

    /** True for user-added custom documents (not a master folder/field slot). */
    public function isCustomSlot(): bool
    {
        if ($this->document_field_id) {
            return false;
        }
        $folderName = optional($this->folder)->name;
        if ($this->document_name === $folderName) {
            return false;
        }
        if (strcasecmp((string) $folderName, 'Terms of Reference') === 0
            && strcasecmp((string) $this->document_name, self::B2_FINAL_DOC_NAME) === 0) {
            return false;
        }
        return true;
    }

    protected $fillable = [
        'ppt_application_id',
        'folder_id',
        'document_field_id',
        'document_name',
        'is_mandatory',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'status',
        'review_note',
        'reviewed_by',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size'    => 'integer',
        'is_mandatory' => 'boolean',
    ];

    /**
     * Mandatory for this application: the per-application choice, else the
     * master field's `required` flag. Folder / custom rows default to optional.
     */
    public function isMandatory(): bool
    {
        if (!is_null($this->is_mandatory)) {
            return (bool) $this->is_mandatory;
        }
        if (!$this->document_field_id) {
            return false;
        }
        return (bool) DocumentField::whereKey($this->document_field_id)->value('required');
    }

    /** Folder (relative to public/) for PPT files — same method as Lease / Mining / EC. */
    public static function uploadDir(?string $applicationNo): string
    {
        return 'uploads/ppt/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($applicationNo ?: 'general'));
    }

    /** Stored file location: public/ (new) or the "public" storage disk (older files). */
    public static function absolutePathFor(?string $filePath): ?string
    {
        if (!$filePath) return null;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) return $p;
        }
        return null;
    }

    /** Browser URL: direct /uploads link, else the inline download route. */
    public function publicUrl(): ?string
    {
        if (!$this->file_path) return null;
        if (is_file(public_path($this->file_path))) {
            return '/' . ltrim($this->file_path, '/');
        }
        return route('ppt-department.documents.download', $this->id) . '?inline=1';
    }

    public static function deleteStoredFile(?string $filePath): void
    {
        if (!$filePath) return;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) @unlink($p);
        }
    }

    public function pptApplication(): BelongsTo
    {
        return $this->belongsTo(PptApplication::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function documentField(): BelongsTo
    {
        return $this->belongsTo(DocumentField::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
