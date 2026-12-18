<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nabet_payment_records')) {
            return;
        }

        Schema::table('nabet_payment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('nabet_payment_records', 'applicable_amount')) {
                $table->decimal('applicable_amount', 12, 2)->nullable()->after('nabet_invoice_id');
            }
            if (!Schema::hasColumn('nabet_payment_records', 'payment_status')) {
                $table->string('payment_status', 32)->default('pending')->after('amount');
            }
        });

        // Backfill existing NABET Application payment records with status/applicable when missing
        if (Schema::hasTable('nabet_applications')) {
            $appRecords = DB::table('nabet_payment_records')
                ->whereNotNull('nabet_application_id')
                ->whereNull('deleted_at')
                ->get();

            foreach ($appRecords as $rec) {
                $app = DB::table('nabet_applications')->where('id', $rec->nabet_application_id)->first();
                if ($app) {
                    $appAmt = $rec->applicable_amount ?? $app->applicable_amount;
                    $paid = (float) $rec->amount;
                    $st = 'pending';
                    if ($paid > 0) {
                        $st = ($appAmt !== null && (float) $appAmt > 0 && $paid < (float) $appAmt) ? 'partial' : 'paid';
                    }
                    DB::table('nabet_payment_records')->where('id', $rec->id)->update([
                        'applicable_amount' => $appAmt,
                        'payment_status'    => $st,
                    ]);
                }
            }
        }

        // Backfill existing NABET Invoice payment records
        if (Schema::hasTable('nabet_invoices')) {
            $invRecords = DB::table('nabet_payment_records')
                ->whereNotNull('nabet_invoice_id')
                ->whereNull('deleted_at')
                ->get();

            foreach ($invRecords as $rec) {
                $inv = DB::table('nabet_invoices')->where('id', $rec->nabet_invoice_id)->first();
                if ($inv) {
                    $appAmt = $rec->applicable_amount ?? ($inv->grand_total > 0 ? $inv->grand_total : null);
                    $paid = (float) $rec->amount;
                    $st = 'pending';
                    if ($paid > 0) {
                        $st = ($appAmt !== null && (float) $appAmt > 0 && $paid < (float) $appAmt) ? 'partial' : 'paid';
                    }
                    DB::table('nabet_payment_records')->where('id', $rec->id)->update([
                        'applicable_amount' => $appAmt,
                        'payment_status'    => $st,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('nabet_payment_records')) {
            return;
        }

        Schema::table('nabet_payment_records', function (Blueprint $table) {
            if (Schema::hasColumn('nabet_payment_records', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('nabet_payment_records', 'applicable_amount')) {
                $table->dropColumn('applicable_amount');
            }
        });
    }
};
