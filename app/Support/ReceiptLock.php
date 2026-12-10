<?php

namespace App\Support;

use App\Models\PaymentReceipt;
use Illuminate\Validation\ValidationException;

/**
 * Once Accounts has issued a receipt for an application, the module's payment
 * step may no longer change the paid amount or mark the fee Free: the receipts,
 * the ledger and the application would stop agreeing. Corrections go through
 * Accounts. The product value and the remark stay editable.
 *
 * Shared by the payment step of Lease, Mining, PPT, DGPS, Drone, EC Certificate
 * and EC Compliance (Environment has the same rule in its own controller).
 */
class ReceiptLock
{
    public const MESSAGE = 'This application has issued receipts. Keep the recorded paid amount and use Accounts for payment corrections.';

    /** Receipt application_type values per module ("ec" and "ec_certificate" are the same module). */
    private const TYPES = [
        'lease'          => ['lease'],
        'mining'         => ['mining'],
        'ppt'            => ['ppt'],
        'dgps'           => ['dgps'],
        'drone'          => ['drone'],
        'ec'             => ['ec', 'ec_certificate'],
        'ec_certificate' => ['ec', 'ec_certificate'],
        'ec_compliance'  => ['ec_compliance'],
    ];

    public static function has(string $type, $applicationId): bool
    {
        if (!$applicationId) {
            return false;
        }
        return PaymentReceipt::whereIn('application_type', self::TYPES[$type] ?? [$type])
            ->where('application_id', $applicationId)
            ->exists();
    }

    /**
     * Stop a save that would change the paid amount, or make the fee Free, on an
     * application that already has receipts.
     *
     * @throws ValidationException
     */
    public static function assert(string $type, $applicationId, ?string $status, float $newPaid, float $currentPaid): void
    {
        if (!self::has($type, $applicationId)) {
            return;
        }
        if ($status === 'free' || round($newPaid, 2) !== round($currentPaid, 2)) {
            throw ValidationException::withMessages(['paid_amount' => self::MESSAGE]);
        }
    }
}
