<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MiningDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'mining_application_id',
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

    public function miningApplication(): BelongsTo
    {
        return $this->belongsTo(MiningApplication::class);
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
     * Detect whether a stored document title was accidentally saved as a filename.
     */
    public static function isFilenameLike(?string $name, ?string $fileName = null): bool
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return true;
        }
        if ($fileName && $trimmed === trim((string) $fileName)) {
            return true;
        }
        return (bool) preg_match('/\.[a-zA-Z0-9]{2,5}$/', $trimmed);
    }

    /**
     * Resolve display title, recovering the master DocumentField name if document_name holds a raw filename.
     */
    public function getDisplayTitleAttribute(): string
    {
        if ($this->document_field_id && self::isFilenameLike($this->document_name, $this->file_name)) {
            $fieldName = $this->relationLoaded('documentField')
                ? $this->documentField?->name
                : DocumentField::whereKey($this->document_field_id)->value('name');
            if (!empty($fieldName)) {
                return $fieldName;
            }
        }

        $name = trim((string) $this->document_name);
        return $name !== '' ? $name : (trim((string) $this->file_name) ?: 'Document');
    }

    /**
     * Mandatory for this application: the wizard's per-application choice,
     * else the master field's `required` flag. Custom documents are optional.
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
}
