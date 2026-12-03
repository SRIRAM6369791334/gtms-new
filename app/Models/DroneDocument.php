<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DroneDocument extends Model
{
    use HasFactory;

    protected $table = 'drone_documents';

    protected $fillable = [
        'drone_survey_id',
        'folder_id',
        'document_field_id',
        'document_name',
        'is_mandatory',
        'is_custom',
        'file_path',
        'file_name',
        'file_size',
        'status',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size'    => 'integer',
        'is_mandatory' => 'boolean',
        'is_custom'    => 'boolean',
    ];

    public function hasFile(): bool
    {
        return self::absolutePathFor($this->file_path) !== null;
    }

    /** New files live under public/uploads/...; older ones may be on the "public" storage disk. */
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
        return route('drone-survey.documents.download', $this->id) . '?inline=1';
    }

    public static function deleteStoredFile(?string $filePath): void
    {
        if (!$filePath) return;
        foreach ([public_path($filePath), storage_path('app/public/' . $filePath), public_path('storage/' . $filePath)] as $p) {
            if (is_file($p)) @unlink($p);
        }
    }

    public function droneSurvey(): BelongsTo
    {
        return $this->belongsTo(DroneSurvey::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }
}
