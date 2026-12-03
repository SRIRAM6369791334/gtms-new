<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Quotation;

/**
 * The amount an application is invoiced for. No built-in default prices.
 *
 *   Free (fee waived)                    -> 0 (the waiver is shown, nothing is charged)
 *   fee recorded on the application      -> that fee
 *   no fee, but the customer has a
 *   quotation line for that service      -> the quoted amount (before GST)
 *   otherwise                            -> 0, and the caller leaves the item out
 */
class InvoicePricing
{
    /** module => words that identify its service on a quotation line */
    private const SERVICE_WORDS = [
        'lease'         => ['lease'],
        'mining'        => ['mining plan', 'mine closure'],
        'environment'   => ['environmental clearance', 'form-1', 'seiaa', ' ec '],
        'ec'            => ['environmental clearance', 'form-1', 'seiaa', ' ec '],
        'ppt'           => ['presentation', 'seac', 'ppt'],
        'dgps'          => ['dgps'],
        'drone'         => ['drone'],
        'ec_compliance' => ['half-yearly', 'half yearly', 'compliance'],
    ];

    /**
     * @param  object|null $record   the module record (Lease, Mining, ...)
     * @param  float       $recorded fee stored on the record (0 when none)
     */
    public static function resolve($record, Customer $customer, string $module, float $recorded): float
    {
        if ($record && ($record->payment_status ?? null) === 'free') {
            return 0.0;
        }
        if ($recorded > 0) {
            return round($recorded, 2);
        }
        return self::quoted($customer, $module) ?? 0.0;
    }

    /** Latest non-rejected quotation line for the service (amount before GST), or null. */
    public static function quoted(Customer $customer, string $module): ?float
    {
        $words = self::SERVICE_WORDS[$module] ?? [];
        if (!$words) {
            return null;
        }
        $quotes = Quotation::with('items')
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'rejected')
            ->orderByDesc('id')
            ->get();

        foreach ($quotes as $q) {
            foreach ($q->items as $item) {
                $hay = ' ' . strtolower((string) $item->service_name) . ' ';
                foreach ($words as $w) {
                    if (str_contains($hay, $w) && (float) $item->subtotal > 0) {
                        return round((float) $item->subtotal, 2);
                    }
                }
            }
        }
        return null;
    }
}
