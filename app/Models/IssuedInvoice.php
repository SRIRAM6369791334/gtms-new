<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssuedInvoice extends Model
{
    protected $fillable = [
        'invoice_type', 'fy', 'seq', 'invoice_no', 'source', 'receipt_id', 'customer_id',
        'signature', 'invoice_date', 'snapshot', 'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'snapshot'     => 'array',
    ];
}
