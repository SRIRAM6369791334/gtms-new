<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EnvironmentDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'environment_documents';

    protected $fillable = [
        'environment_project_id',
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
        'reviewed_at',
        'uploaded_by',
        'uploaded_at',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'file_size' => 'integer',
        'reviewed_at' => 'datetime',
        'uploaded_at' => 'datetime',
    ];

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class);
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

    /**
     * Mandatory for this project: the per-project choice, else the master
     * field's `required` flag. Custom / carried documents are optional.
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

    /**
     * Folder (relative to public/) where EC files are saved — same method as
     * Lease (uploads/lease/...) and Mining (uploads/mining/...).
     */
    public static function uploadDir(?string $projectCode): string
    {
        $code = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($projectCode ?: 'draft'));
        return 'uploads/environment/' . $code;
    }

    /**
     * Full path of the stored file. New files live under public/uploads/...;
     * older ones were saved on the "public" storage disk (storage/app/public).
     */
    public static function absolutePathFor(?string $filePath): ?string
    {
        if (!$filePath) return null;
        $candidates = [public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)];
        foreach ($candidates as $p) {
            if (is_file($p)) return $p;
        }
        return null;
    }

    public function absolutePath(): ?string
    {
        return self::absolutePathFor($this->file_path);
    }

    /**
     * Browser URL for the file: a direct /uploads/... link for files saved in
     * public/, otherwise the inline download route (works without storage:link).
     */
    public function publicUrl(): ?string
    {
        if (!$this->file_path) return null;
        if (is_file(public_path($this->file_path))) {
            return asset($this->file_path);
        }
        return route('eviron.documents.download', $this->id) . '?inline=1';
    }

    /**
     * Delete the stored file wherever it was saved.
     */
    public static function deleteStoredFile(?string $filePath): void
    {
        if (!$filePath) return;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) @unlink($p);
        }
    }
}
