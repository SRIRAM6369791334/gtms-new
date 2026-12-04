<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TempTaxInvoiceItem extends Model
{
    use HasFactory;

    protected $table = 'temp_tax_invoice_items';

    protected $fillable = [
        'temp_tax_invoice_id',
        'sort_order',
        'service_title',
        'sac_code',
        'qty',
        'item_ref',
        'description_bullets',
        'amount',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'amount'     => 'decimal:2',
        'qty'        => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(TempTaxInvoice::class, 'temp_tax_invoice_id');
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
