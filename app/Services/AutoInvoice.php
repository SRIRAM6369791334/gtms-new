<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\PaymentReceipt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Money typed in a module's Payment step gets its receipt and its Proforma / Tax / Invoice
 * numbers on its own when it is saved: an advance or part payment at once (with the real
 * balance due), so its receipt comes before the receipts of later payments.
 *
 * Collect Payment makes its own receipt, so it switches this off while it works
 * (otherwise the same money would be receipted twice).
 */
class AutoInvoice
{
    /** Set by Collect Payment while it saves an application and creates its receipt. */
    public static bool $suspended = false;

    /** Module type => model class, from the same list Ledger and Reports use. */
    private static function typeOf(Model $app): ?string
    {
        foreach (ApplicationCollections::modules() as $type => [$cls]) {
            if ($app instanceof $cls) {
                return $type;
            }
        }
        return null;
    }

    /** The branch the receipt belongs to: the application's own (so branch staff can see it), else the user's. */
    public static function branchOf(Model $app): ?int
    {
        $branch = $app->branch_id ?? null;
        if (!$branch && method_exists($app, 'environmentProject')) {
            $branch = $app->environmentProject?->branch_id;   // EC Certificate has no branch of its own
        }
        return $branch ?: Auth::user()?->branch_id;
    }

    /** Called after an application is saved. Never breaks the save. */
    public static function afterSave(Model $app): void
    {
        if (self::$suspended) {
            return;
        }
        try {
            self::generate($app);
        } catch (\Throwable $e) {
            Log::error('Auto invoice failed for ' . get_class($app) . ' #' . $app->getKey() . ': ' . $e->getMessage());
        }
    }

    private static function generate(Model $app): void
    {
        $type = self::typeOf($app);
        if (!$type || empty($app->customer_id)) {
            return;
        }

        // Only when something about the payment or the submission changed (not on every save)
        $paymentChanged = $app->wasChanged(['paid_amount', 'payment_status', 'pending_amount', 'product_value']);
        $submitted = false;
        $isDraft = ApplicationCollections::modules()[$type][3];
        if ($app->wasChanged() && !$app->wasRecentlyCreated) {
            $before = (new $app)->forceFill($app->getOriginal());
            $submitted = $isDraft($before) && !$isDraft($app);
        }
        if (!$paymentChanged && !$submitted && !$app->wasRecentlyCreated) {
            return;
        }

        self::receiptWhatIsPaid($app, $type);
    }

    /**
     * Collect Payment calls this after it finished: if the application is now fully paid and part of
     * the money was typed in its own Payment step, that part gets its receipt and invoices too.
     */
    public static function catchUp(Model $app): void
    {
        try {
            if ($type = self::typeOf($app)) {
                self::receiptWhatIsPaid($app->fresh(), $type);
            }
        } catch (\Throwable $e) {
            Log::error('Auto invoice catch-up failed for ' . get_class($app) . ' #' . $app->getKey() . ': ' . $e->getMessage());
        }
    }

    /** Receipt (and number) the paid money that has no receipt yet, for a submitted, non-Free application that is part paid (advance) or fully paid ($fullOnly: fully paid only). */
    public static function receiptWhatIsPaid(Model $app, string $type, ?\DateTimeInterface $date = null, ?string $note = null, bool $fullOnly = false): bool
    {
        $isDraft = ApplicationCollections::modules()[$type][3];
        if (empty($app->customer_id) || $isDraft($app) || ($app->payment_status ?? null) === 'free') {
            return false;
        }
        $paid = round((float) ($app->paid_amount ?? 0), 2);
        $pending = round((float) ($app->pending_amount ?? 0), 2);
        $fullyPaid = ($app->payment_status ?? null) === 'paid' && $pending <= 0.004;
        if ($paid <= 0.004 || ($fullOnly && !$fullyPaid)) {
            return false;
        }
        if (!$fullyPaid && ($app->payment_status ?? null) !== 'partial') {
            return false; // receipted only when the Payment step says part paid or paid
        }
        // an advance / part payment: the receipt shows what is still due after it
        $balanceDue = $fullyPaid ? 0.0 : $pending;

        return DB::transaction(function () use ($app, $type, $paid, $date, $note, $balanceDue, $fullyPaid) {
            $already = round((float) PaymentReceipt::where(function ($q) use ($type) {
                    $q->where('application_type', $type);
                    if ($type === 'ec') {
                        $q->orWhere('application_type', 'ec_certificate');
                    }
                })
                ->where('application_id', $app->getKey())
                ->lockForUpdate()
                ->sum(DB::raw('amount_paid - gst_amount')), 2); // the fee part (GST from Record Payment is apart)

            $unreceipted = round($paid - $already, 2);
            if ($unreceipted <= 0.004) {
                return false; // already receipted
            }
            // GST on top of the fee, not yet received, is still due as well (a Free application owes none)
            $gstPaid = \App\Support\ApplicationGst::paid($type, (int) $app->getKey());
            $gstDue = ($app->payment_status ?? null) === 'free' ? 0.0
                : \App\Support\ApplicationGst::split((float) ($app->product_value ?? 0), \App\Support\ApplicationGst::rates($type, (int) $app->getKey()))['gst'];
            $balanceDue = round($balanceDue + max(0.0, $gstDue - $gstPaid), 2);

            $receipt = PaymentReceipt::create([
                'receipt_number'   => PaymentReceipt::generateReceiptNumber(),
                'customer_id'      => $app->customer_id,
                'application_type' => $type,
                'application_id'   => $app->getKey(),
                'amount_paid'      => $unreceipted,
                'balance_due'      => $balanceDue,
                'previous_paid'    => round($already + $gstPaid, 2),
                'payment_mode'     => 'NEFT/RTGS', // bank transfer; the receipt is in the default bank account
                'bank_account_id'  => BankAccount::where('is_default', true)->value('id') ?? BankAccount::value('id'),
                'transaction_date' => ($date ? \Carbon\Carbon::instance($date) : now())->toDateString(),
                'notes'            => $note ?? ($fullyPaid
                    ? 'Auto-generated: payment recorded in the application\'s Payment step.'
                    : 'Auto-generated: advance / part payment recorded in the application\'s Payment step.'),
                'branch_id'        => self::branchOf($app),
                'created_by'       => Auth::id() ?? $app->created_by,
            ]);
            app(InvoiceNumbering::class)->forReceipt($receipt);
            return true;
        });
    }
}
