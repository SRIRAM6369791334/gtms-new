<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Folder extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'name',
        'sort_order',
        'status',
    ];

    public static function activeFor(string $code): Builder
    {
        return static::query()->where('status', 1)
            ->whereIn('module_id', Module::query()->select('id')->where('code', $code));
    }

    /** Only use a default when no folder was supplied. Never substitute a foreign ID. */
    public static function uploadId(string $code, ?int $id, ?array $names = null): int
    {
        $query = static::activeFor($code);
        if ($names !== null) {
            $query->whereIn('name', $names);
        }
        if ($id !== null) {
            $query->whereKey($id);
        } else {
            $query->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', ['Documents'])
                ->orderBy('sort_order')->orderBy('id');
        }
        $resolved = $query->value('id');
        if (! $resolved) {
            throw ValidationException::withMessages([
                'folder_id' => 'Choose an active folder for this application.',
            ]);
        }

        return (int) $resolved;
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function documentFields(): HasMany
    {
        return $this->hasMany(DocumentField::class)->orderBy('sort_order');
    }

    public function leaseDocuments(): HasMany
    {
        return $this->hasMany(LeaseDocument::class);
    }

    public function miningDocuments(): HasMany
    {
        return $this->hasMany(MiningDocument::class);
    }

    public function environmentDocuments(): HasMany
    {
        return $this->hasMany(EnvironmentDocument::class);
    }

    public function pptDocuments(): HasMany
    {
        return $this->hasMany(PptDocument::class);
    }

    public function dgpsDocuments(): HasMany
    {
        return $this->hasMany(DgpsDocument::class);
    }

    public function droneDocuments(): HasMany
    {
        return $this->hasMany(DroneDocument::class);
    }
}
