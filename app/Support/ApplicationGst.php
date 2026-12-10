<?php

namespace App\Support;

use App\Models\PaymentReceipt;
use App\Services\ApplicationCollections;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * GST on top of an application's fee.
 *
 * The fee (product_value, set in the application's Payment step) is the value before GST, and
 * the application's own paid / pending / status keep counting the fee only. GST is due on top of
 * it: SGST 9% + CGST 9% unless application_gst holds other rates for that application (changed on
 * Record Payment; 0 + 0 means no GST). A Free application owes no GST. A payment goes to the fee
 * first and the rest to GST; each receipt keeps its GST part in payment_receipts.gst_amount
 * (amount_paid is the whole sum received). The invoices use the same rates.
 */
class ApplicationGst
{
    public const DEFAULT_SGST = 9.0;
    public const DEFAULT_CGST = 9.0;
    public const MAX_RATE = 50.0; // each of SGST / CGST

    /** Receipt types that belong to one application type (EC receipts were saved under two names). */
    public static function receiptTypes(string $type): array
    {
        $t = ApplicationCollections::normalizeType($type);
        return $t === 'ec' ? ['ec', 'ec_certificate'] : [$t];
    }

    public static function key(string $type, int $id): string
    {
        return ApplicationCollections::normalizeType($type) . '_' . $id;
    }

    public static function defaults(): array
    {
        return ['sgst' => self::DEFAULT_SGST, 'cgst' => self::DEFAULT_CGST];
    }

    /** ['sgst' => %, 'cgst' => %] of this application (the default 9 + 9 when none is stored). */
    public static function rates(string $type, int $id): array
    {
        $r = DB::table('application_gst')
            ->where('application_type', ApplicationCollections::normalizeType($type))
            ->where('application_id', $id)
            ->first(['sgst_rate', 'cgst_rate']);
        return $r ? ['sgst' => (float) $r->sgst_rate, 'cgst' => (float) $r->cgst_rate] : self::defaults();
    }

    /** "type_id" => ['sgst', 'cgst'] for every application with its own rates (the rest use the default). */
    public static function storedRates(): array
    {
        return DB::table('application_gst')->get(['application_type', 'application_id', 'sgst_rate', 'cgst_rate'])
            ->mapWithKeys(fn ($r) => [$r->application_type . '_' . $r->application_id => ['sgst' => (float) $r->sgst_rate, 'cgst' => (float) $r->cgst_rate]])
            ->all();
    }

    /** SGST and CGST amounts of a fee, each rounded on its own (as the invoices print them). */
    public static function split(float $fee, array $rates): array
    {
        $fee = max(0.0, $fee);
        $sgst = round($fee * (float) ($rates['sgst'] ?? 0) / 100, 2);
        $cgst = round($fee * (float) ($rates['cgst'] ?? 0) / 100, 2);
        return ['sgst' => $sgst, 'cgst' => $cgst, 'gst' => round($sgst + $cgst, 2)];
    }

    /** GST already received on this application's receipts. */
    public static function paid(string $type, int $id, bool $lock = false): float
    {
        $q = PaymentReceipt::whereIn('application_type', self::receiptTypes($type))->where('application_id', $id);
        if ($lock) {
            $q->lockForUpdate();
        }
        return round((float) $q->sum('gst_amount'), 2);
    }

    /** "type_id" => GST received, over all receipts (or one customer's). */
    public static function paidMap(?int $customerId = null): array
    {
        $q = PaymentReceipt::where('gst_amount', '>', 0);
        if ($customerId) {
            $q->where('customer_id', $customerId);
        }
        return $q->get(['application_type', 'application_id', 'gst_amount'])
            ->groupBy(fn ($r) => ApplicationCollections::normalizeType($r->application_type) . '_' . $r->application_id)
            ->map(fn ($g) => round((float) $g->sum('gst_amount'), 2))
            ->all();
    }

    /** GST due and not yet received, over all applications (from ApplicationCollections). */
    public static function totalPending(): float
    {
        return round((float) app(ApplicationCollections::class)->applications()->sum('gst_pending'), 2);
    }

    /** Store this application's rates (the default rates are stored as well, so they stay fixed). */
    public static function set(string $type, int $id, float $sgst, float $cgst): void
    {
        DB::table('application_gst')->updateOrInsert(
            ['application_type' => ApplicationCollections::normalizeType($type), 'application_id' => $id],
            ['sgst_rate' => round($sgst, 2), 'cgst_rate' => round($cgst, 2), 'enabled_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()]
        );
    }

    /** "9" / "2.5": a rate for a label. */
    public static function pct(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
    }

    /** The rate a printed SGST / CGST line stands for, from its amount and the taxable value. */
    public static function pctOf(float $tax, float $subtotal, ?float $stored = null): string
    {
        if ($stored !== null) {
            return self::pct($stored);
        }
        return $subtotal > 0 ? self::pct(round($tax / $subtotal * 100, 2)) : self::pct(self::DEFAULT_SGST);
    }
}
