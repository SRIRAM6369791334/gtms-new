<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Standalone Temporary Tax Invoice.
 * Intentionally decoupled from customers, receipts, ledgers, reports, and applications.
 */
class TempTaxInvoice extends Model
{
    use HasFactory;

    protected $table = 'temp_tax_invoices';

    protected $fillable = [
        'invoice_no',
        'invoice_date',
        'gstin',
        'pan',
        'consignee_name',
        'consignee_address',
        'consignee_district',
        'consignee_state',
        'consignee_gstin',
        'work_authorized_by',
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
        'subtotal',
        'gst_rate',
        'gst_amount',
        'grand_total',
        'amount_in_words',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'subtotal'     => 'decimal:2',
        'gst_rate'     => 'decimal:2',
        'gst_amount'   => 'decimal:2',
        'grand_total'  => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TempTaxInvoiceItem::class, 'temp_tax_invoice_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Recalculate subtotal, GST, grand total, and Indian words from line items.
     */
    public function recalculateTotals(): self
    {
        $subtotal = round((float) $this->items()->sum('amount'), 2);
        $rate = max(0.0, (float) ($this->gst_rate ?? 18.0));
        $gstAmount = round($subtotal * ($rate / 100), 2);
        $grandTotal = round($subtotal + $gstAmount, 2);

        $this->subtotal = $subtotal;
        $this->gst_amount = $gstAmount;
        $this->grand_total = $grandTotal;
        $this->amount_in_words = Quotation::formatRupeesOnly(
            Quotation::convertToIndianCurrencyWords($grandTotal)
        );

        return $this;
    }

    /**
     * Generate next sequential Temporary Tax Invoice number.
     */
    public static function nextInvoiceNumber(): string
    {
        $fy = date('Y') . '-' . substr((string) (date('Y') + 1), 2);
        $prefix = "GTMS/{$fy}/TTI-";
        $last = self::where('invoice_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_no');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
