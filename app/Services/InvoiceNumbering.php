<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\IssuedInvoice;
use App\Models\PaymentReceipt;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Running invoice numbers, saved once and never recomputed.
 *
 *   Proforma  GTMS/2026-27/PI0001
 *   Tax       GTMS/2026-27/TI0001
 *   Invoice   GTMS/2026-27/INV0001
 *
 * The number counts per type inside a financial year (April - March).
 */
class InvoiceNumbering
{
    public const TYPES = ['proforma', 'tax', 'taxbill'];

    private const CODES = ['proforma' => 'PI', 'tax' => 'TI', 'taxbill' => 'INV'];

    /** "2026-27" for dates from 1 Apr 2026 to 31 Mar 2027. */
    public static function financialYear(Carbon $date): string
    {
        $start = $date->month >= 4 ? $date->year : $date->year - 1;
        return $start . '-' . substr((string) ($start + 1), 2);
    }

    /**
     * The three invoices (Proforma, Tax, Invoice) of one payment receipt: kept
     * if they exist, issued now if not. Returns type => IssuedInvoice.
     */
    public function forReceipt(PaymentReceipt $receipt): array
    {
        $date = $receipt->transaction_date ? Carbon::parse($receipt->transaction_date) : now();
        $out = [];
        foreach (self::TYPES as $type) {
            $out[$type] = IssuedInvoice::where('receipt_id', $receipt->id)->where('invoice_type', $type)->first()
                ?? $this->issue($type, [
                    'source'       => 'receipt',
                    'receipt_id'   => $receipt->id,
                    'customer_id'  => $receipt->customer_id,
                    'invoice_date' => $date->toDateString(),
                ], $date);
        }
        return $out;
    }

    /** The saved invoice for this customer, type and selection, or null when it has not been issued yet. */
    public function findTracking(Customer $customer, string $type, string $signature): ?IssuedInvoice
    {
        return IssuedInvoice::where('source', 'tracking')
            ->where('customer_id', $customer->id)
            ->where('invoice_type', $type)
            ->where('signature', $signature)
            ->first();
    }

    /**
     * A customer-level invoice (Customer Tracking). The same selection with the
     * same amounts is the same invoice; a change in either is a new invoice.
     */
    public function forTracking(Customer $customer, string $type, string $signature): IssuedInvoice
    {
        $existing = IssuedInvoice::where('source', 'tracking')
            ->where('customer_id', $customer->id)
            ->where('invoice_type', $type)
            ->where('signature', $signature)
            ->first();
        if ($existing) {
            return $existing;
        }
        return $this->issue($type, [
            'source'       => 'tracking',
            'customer_id'  => $customer->id,
            'signature'    => $signature,
            'invoice_date' => now()->toDateString(),
        ], now());
    }

    /** Give a new number inside (type, financial year); retries if two users race. */
    private function issue(string $type, array $attrs, Carbon $date): IssuedInvoice
    {
        $fy = self::financialYear($date);
        for ($try = 0; $try < 5; $try++) {
            try {
                return DB::transaction(function () use ($type, $attrs, $fy) {
                    $seq = 1 + (int) IssuedInvoice::where('invoice_type', $type)->where('fy', $fy)->lockForUpdate()->max('seq');
                    return IssuedInvoice::create($attrs + [
                        'invoice_type' => $type,
                        'fy'           => $fy,
                        'seq'          => $seq,
                        'invoice_no'   => 'GTMS/' . $fy . '/' . self::CODES[$type] . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                        'created_by'   => Auth::id(),
                    ]);
                });
            } catch (QueryException $e) {
                // duplicate (type, fy, seq) from a parallel request: take the next number
                if ($try === 4) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Could not issue an invoice number.');
    }
}
