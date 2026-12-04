<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TempBillItem extends Model
{
    protected $table = 'temp_bill_items';

    protected $fillable = [
        'temp_bill_id',
        'sort_order',
        'description_bullets',
        'amount',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'amount'     => 'decimal:2',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(TempBill::class, 'temp_bill_id');
    }

    /**
     * Split multi-line description text into clean bullet points.
     */
    public function getBulletsAttribute(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $this->description_bullets) ?: [];
        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }
}
