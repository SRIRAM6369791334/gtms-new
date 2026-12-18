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

    public const INVOICE_CATEGORIES = [
        'annual'           => 'Annual Invoice',
        'training_program' => 'Training Program Invoice',
        'other'            => 'Other',
    ];

    protected $fillable = [
        'nabet_application_id',
        'nabet_bank_account_id',
        'invoice_no',
        'invoice_type',
        'invoice_category',
        'invoice_title',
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
        'transaction_date',
        'notes',
        'current_step',
        'declaration_accepted',
        'seal_mode',
        'seal_image_path',
        'seal_caption',
        'created_by',
    ];

    protected $casts = [
        'invoice_date'         => 'date',
        'due_date'             => 'date',
        'transaction_date'     => 'date',
        'subtotal'             => 'decimal:2',
        'gst_rate'             => 'decimal:2',
        'is_interstate'        => 'boolean',
        'cgst_amount'          => 'decimal:2',
        'sgst_amount'          => 'decimal:2',
        'igst_amount'          => 'decimal:2',
        'grand_total'          => 'decimal:2',
        'paid_amount'          => 'decimal:2',
        'balance_due'          => 'decimal:2',
        'current_step'         => 'integer',
        'declaration_accepted' => 'boolean',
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

    public function documents(): HasMany
    {
        return $this->hasMany(NabetInvoiceDocument::class, 'nabet_invoice_id')->orderBy('id');
    }

    public function paymentRecords(): HasMany
    {
        return $this->hasMany(NabetPaymentRecord::class, 'nabet_invoice_id')->orderBy('transaction_date')->orderBy('id');
    }

    public function getCategoryLabelAttribute(): string
    {
        if ($this->invoice_category && isset(self::INVOICE_CATEGORIES[$this->invoice_category])) {
            return self::INVOICE_CATEGORIES[$this->invoice_category];
        }
        return $this->invoice_type === 'proforma_invoice' ? 'Proforma Invoice' : 'Tax Invoice';
    }
}
