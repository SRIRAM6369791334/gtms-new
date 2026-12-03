<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NabetInvoiceItem extends Model
{
    protected $table = 'nabet_invoice_items';

    protected $fillable = [
        'nabet_invoice_id',
        'description',
        'sac_code',
        'quantity',
        'unit_price',
        'line_total',
        'sort_order',
    ];

    protected $casts = [
        'quantity'   => 'decimal:2',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(NabetInvoice::class, 'nabet_invoice_id');
    }
}
