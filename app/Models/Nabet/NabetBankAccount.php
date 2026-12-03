<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;

class NabetBankAccount extends Model
{
    protected $table = 'nabet_bank_accounts';

    protected $fillable = [
        'bank_name',
        'account_name',
        'account_number',
        'ifsc_code',
        'branch_name',
        'is_default',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
    ];
}
