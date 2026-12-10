<?php

namespace App\Console\Commands;

use App\Services\ApplicationCollections;
use App\Services\AutoInvoice;
use Illuminate\Console\Command;

/**
 * One-time catch-up: every submitted, fully paid, non-Free application whose paid money has no
 * receipt yet gets its receipt and its Proforma / Tax / Invoice numbers.
 * With --partial, applications that are part paid (an advance typed in their Payment step before
 * advances were receipted automatically) get their advance receipt too, showing the balance due.
 *
 *   php artisan invoices:backfill --dry             (list only)
 *   php artisan invoices:backfill                   (do it)
 *   php artisan invoices:backfill --partial --dry   (fully paid + part paid, list only)
 *   php artisan invoices:backfill --partial         (fully paid + part paid, do it)
 */
class BackfillInvoices extends Command
{
    protected $signature = 'invoices:backfill
        {--dry : only list what would be receipted}
        {--partial : also receipt the advance of part-paid applications}';
    protected $description = 'Receipt and number the invoices of applications that are paid (or, with --partial, part paid) but have no receipt yet';

    public function handle(ApplicationCollections $collections): int
    {
        $partial = (bool) $this->option('partial');

        $rows = $collections->directPaymentsAll()
            ->filter(function ($a) use ($partial) {
                if ($a->is_free || $a->direct_paid <= 0.004) {
                    return false;
                }
                $full = $a->payment_status === 'paid' && $a->pending <= 0.004;
                return $full || ($partial && $a->payment_status === 'partial');
            })
            ->sortBy(fn ($a) => [$a->created_at?->timestamp ?? 0, $a->id])
            ->values();

        if ($rows->isEmpty()) {
            $this->info($partial
                ? 'Nothing to do: every paid and part-paid application already has its receipt.'
                : 'Nothing to do: every fully paid application already has its receipt.');
            return self::SUCCESS;
        }

        $this->table(['Module', 'Application', 'Customer', 'Status', 'To receipt (Rs)', 'Balance due (Rs)'], $rows->map(fn ($a) => [
            $a->module, $a->ref, $a->customer?->company_name ?: $a->customer?->customer_name,
            $a->payment_status, number_format($a->direct_paid, 2), number_format(max(0, $a->pending), 2),
        ])->all());

        if ($this->option('dry')) {
            $this->warn($rows->count() . ' receipt(s) would be created (dry run).');
            return self::SUCCESS;
        }

        $done = 0;
        foreach ($rows as $a) {
            $model = ApplicationCollections::modules()[$a->type][0]::find($a->id);
            if (!$model) {
                continue;
            }
            $isPartial = $a->payment_status === 'partial';
            $note = $isPartial
                ? 'Backfilled: advance / part payment recorded in the application before advances were receipted automatically.'
                : 'Backfilled: full payment recorded in the application before invoices were issued automatically.';
            if (AutoInvoice::receiptWhatIsPaid($model, $a->type, $a->updated_at, $note, !$isPartial)) {
                $done++;
            }
        }
        $this->info("{$done} receipt(s) created with their invoice numbers.");
        return self::SUCCESS;
    }
}
