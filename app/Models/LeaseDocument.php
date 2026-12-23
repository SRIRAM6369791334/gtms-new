<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaseDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lease_application_id',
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
        'reviewed_at' => 'datetime',
        'uploaded_at' => 'datetime',
    ];

    /**
     * Standard statutory mandatory field IDs in GTMS Lease module:
     * 1: Land Document
     * 3: Adangal & A-register
     * 4: Patta & Encumbrance Certificate
     * 8: Mineral Management System – Application
     * 10: Lease application – signed, FMB, Plan
     * 11: Affidavit – Income Tax
     * 13: Affidavit – Mining Due
     * 14: Affidavit – Mining Lease
     * 17: Plan Source File
     * 18: KML File
     * 19: Plan PDF
     */
    public const MANDATORY_FIELD_IDS = [1, 3, 4, 8, 10, 11, 13, 14, 17, 18, 19];

    public function isMandatory(): bool
    {
        if (isset($this->attributes['is_mandatory']) && !is_null($this->attributes['is_mandatory'])) {
            return (bool)$this->attributes['is_mandatory'];
        }
        if ($this->document_field_id) {
            return in_array((int)$this->document_field_id, self::MANDATORY_FIELD_IDS, true);
        }
        if (preg_match('/^(\d+)\./', (string)$this->document_name, $m)) {
            return in_array((int)$m[1], self::MANDATORY_FIELD_IDS, true);
        }
        return false;
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
    }

    public function getChecklistGroupAttribute(): ?int
    {
        return \App\Support\LeaseChecklist::group($this->folder_id);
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
