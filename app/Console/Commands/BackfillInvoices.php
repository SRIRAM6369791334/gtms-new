<?php

namespace App\Console\Commands;

use App\Services\ApplicationCollections;
use App\Services\AutoInvoice;
use Illuminate\Console\Command;

/**
 * One-time catch-up: every submitted, fully paid, non-Free application whose paid money has no
 * receipt yet gets its receipt and its Proforma / Tax / Invoice numbers.
 *
 *   php artisan invoices:backfill --dry   (list only)
 *   php artisan invoices:backfill         (do it)
 */
class BackfillInvoices extends Command
{
    protected $signature = 'invoices:backfill {--dry : only list what would be receipted}';
    protected $description = 'Receipt and number the invoices of applications that are fully paid but have no receipt yet';

    public function handle(ApplicationCollections $collections): int
    {
        $rows = $collections->directPaymentsAll()
            ->filter(fn ($a) => !$a->is_free && $a->payment_status === 'paid' && $a->pending <= 0.004 && $a->direct_paid > 0.004)
            ->sortBy(fn ($a) => [$a->created_at?->timestamp ?? 0, $a->id])
            ->values();

        if ($rows->isEmpty()) {
            $this->info('Nothing to do: every fully paid application already has its receipt.');
            return self::SUCCESS;
        }

        $this->table(['Module', 'Application', 'Customer', 'To receipt (Rs)'], $rows->map(fn ($a) => [
            $a->module, $a->ref, $a->customer?->company_name ?: $a->customer?->customer_name, number_format($a->direct_paid, 2),
        ])->all());

        if ($this->option('dry')) {
            $this->warn($rows->count() . ' receipt(s) would be created (dry run).');
            return self::SUCCESS;
        }

        $done = 0;
        foreach ($rows as $a) {
            $model = ApplicationCollections::modules()[$a->type][0]::find($a->id);
            if ($model && AutoInvoice::receiptWhatIsPaid($model, $a->type, $a->updated_at, 'Backfilled: full payment recorded in the application before invoices were issued automatically.')) {
                $done++;
            }
        }
        $this->info("{$done} receipt(s) created with their invoice numbers.");
        return self::SUCCESS;
    }
}
