<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Standalone Temporary Bill (no GST).
 * Intentionally decoupled from customers, receipts, ledgers, reports, and applications.
 */
class TempBill extends Model
{
    protected $table = 'temp_bills';

    protected $fillable = [
        'bill_no',
        'bill_date',
        'gstin',
        'pan',
        'consignee_name',
        'consignee_address',
        'consignee_district',
        'consignee_state',
        'consignee_gstin',
        'work_order_via',
        'contact_person',
        'contact_no',
        'subject',
        'reference_mineral',
        'reference_details',
        'reference_staff',
        'authorized_signatory_label',
        'bank_account_name',
        'bank_account_number',
        'bank_name_branch',
        'bank_ifsc_code',
        'gst_applied',
        'gst_rate',
        'subtotal',
        'gst_amount',
        'total_amount',
        'amount_in_words',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'bill_date'    => 'date',
        'total_amount' => 'decimal:2',
        'gst_applied'  => 'boolean',
        'gst_rate'     => 'decimal:2',
        'subtotal'     => 'decimal:2',
        'gst_amount'   => 'decimal:2',
    ];

    /** Half of the GST rate, i.e. the SGST (= CGST) percentage. */
    public function halfGstRate(): float
    {
        return round(((float) ($this->gst_rate ?: 18)) / 2, 2);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TempBillItem::class, 'temp_bill_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Recalculate the total and its Indian words from the line items.
     */
    public function recalculateTotals(): self
    {
        $subtotal = round((float) $this->items()->sum('amount'), 2);
        // SGST and CGST are rounded separately, the same way the Invoice prints them
        $half = $this->gst_applied ? round($subtotal * $this->halfGstRate() / 100, 2) : 0.0;
        $total = round($subtotal + 2 * $half, 2);

        $this->subtotal = $subtotal;
        $this->gst_amount = round(2 * $half, 2);
        $this->total_amount = $total;
        $this->amount_in_words = Quotation::formatRupeesOnly(
            Quotation::convertToIndianCurrencyWords($total)
        );

        return $this;
    }

    /**
     * Next sequential Temp Bill number, e.g. GTMS/2026-27/TB-0001.
     */
    public static function nextBillNumber(): string
    {
        $fy = date('Y') . '-' . substr((string) (date('Y') + 1), 2);
        $prefix = "GTMS/{$fy}/TB-";
        $last = self::where('bill_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('bill_no');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
