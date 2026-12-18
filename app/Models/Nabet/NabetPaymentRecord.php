<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NabetPaymentRecord extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_payment_records';

    protected $fillable = [
        'nabet_application_id',
        'nabet_invoice_id',
        'applicable_amount',
        'amount',
        'payment_status',
        'payment_mode',
        'transaction_date',
        'transaction_ref',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'applicable_amount' => 'decimal:2',
        'amount'            => 'decimal:2',
        'transaction_date'  => 'date',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(NabetApplication::class, 'nabet_application_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(NabetInvoice::class, 'nabet_invoice_id');
    }
}
