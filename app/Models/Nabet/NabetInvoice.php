<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NabetInvoice extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_invoices';

    protected $fillable = [
        'nabet_application_id',
        'nabet_bank_account_id',
        'invoice_no',
        'invoice_type',
        'invoice_date',
        'due_date',
        'bill_to_name',
        'bill_to_gstin',
        'bill_to_address',
        'subtotal',
        'gst_rate',
        'is_interstate',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'grand_total',
        'paid_amount',
        'balance_due',
        'status',
        'payment_mode',
        'transaction_ref',
        'notes',
        'seal_mode',
        'seal_image_path',
        'seal_caption',
        'created_by',
    ];

    protected $casts = [
        'invoice_date'  => 'date',
        'due_date'      => 'date',
        'subtotal'      => 'decimal:2',
        'gst_rate'      => 'decimal:2',
        'is_interstate' => 'boolean',
        'cgst_amount'   => 'decimal:2',
        'sgst_amount'   => 'decimal:2',
        'igst_amount'   => 'decimal:2',
        'grand_total'   => 'decimal:2',
        'paid_amount'   => 'decimal:2',
        'balance_due'   => 'decimal:2',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(NabetBankAccount::class, 'nabet_bank_account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(NabetInvoiceItem::class, 'nabet_invoice_id')->orderBy('sort_order');
    }
}
