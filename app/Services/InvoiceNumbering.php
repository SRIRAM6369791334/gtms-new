<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\IssuedInvoice;
use App\Models\PaymentReceipt;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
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
            $find = fn () => IssuedInvoice::where('receipt_id', $receipt->id)->where('invoice_type', $type)->first();
            $out[$type] = $find() ?? $this->issue($type, [
                'source'       => 'receipt',
                'receipt_id'   => $receipt->id,
                'customer_id'  => $receipt->customer_id,
                'invoice_date' => $date->toDateString(),
            ], $date, $find);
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
    public function forTracking(Customer $customer, string $type, string $signature, array $applicationKeys): IssuedInvoice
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
            'snapshot'     => ['application_keys' => $applicationKeys],
            'customer_id'  => $customer->id,
            'signature'    => $signature,
            'invoice_date' => now()->toDateString(),
        ], now());
    }

    /**
     * One combined invoice made from several receipts of a customer: a new PI, TI and
     * Invoice number. The same selection of receipts keeps the same numbers on every
     * reprint; another selection gets new numbers. Returns type => IssuedInvoice.
     */
    public function forCombined(int $customerId, string $signature, Carbon $date): array
    {
        $out = [];
        foreach (self::TYPES as $type) {
            $out[$type] = IssuedInvoice::where('source', 'combined')
                ->where('customer_id', $customerId)
                ->where('invoice_type', $type)
                ->where('signature', $signature)
                ->first()
                ?? $this->issue($type, [
                    'source'       => 'combined',
                    'customer_id'  => $customerId,
                    'signature'    => $signature,
                    'invoice_date' => $date->toDateString(),
                ], $date);
        }
        return $out;
    }

    /**
     * Give a new number inside (type, financial year).
     *
     * The highest number is read without FOR UPDATE: a locking range read takes gap locks, and two
     * users issuing at the same moment then deadlock on the insert (MySQL error 1213, a 500 error for
     * one of them). The unique (type, fy, seq) index keeps numbers unique instead: when another user
     * took the number first, the insert fails and the next number is tried. $find returns the row when
     * another user issued this very invoice meanwhile (same receipt), so it is not issued twice.
     */
    private function issue(string $type, array $attrs, Carbon $date, ?callable $find = null): IssuedInvoice
    {
        $fy = self::financialYear($date);
        $seq = 0;
        for ($try = 0; $try < 10; $try++) {
            $seq = max($seq + 1, 1 + (int) IssuedInvoice::where('invoice_type', $type)->where('fy', $fy)->max('seq'));
            try {
                return DB::transaction(fn () => IssuedInvoice::create($attrs + [
                    'invoice_type' => $type,
                    'fy'           => $fy,
                    'seq'          => $seq,
                    'invoice_no'   => 'GTMS/' . $fy . '/' . self::CODES[$type] . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'created_by'   => Auth::id(),
                ]));
            } catch (UniqueConstraintViolationException $e) {
                if ($find && ($row = $find())) {
                    return $row;
                }
                if ($try === 9) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Could not issue an invoice number.');
    }
}
