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
            Schema::create('nabet_payment_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nabet_application_id')
                    ->nullable()
                    ->constrained('nabet_applications')
                    ->cascadeOnDelete();
                $table->foreignId('nabet_invoice_id')
                    ->nullable()
                    ->constrained('nabet_invoices')
                    ->cascadeOnDelete();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('payment_mode', 100)->nullable();
                $table->date('transaction_date')->nullable();
                $table->string('transaction_ref', 120)->nullable();
                $table->string('remarks', 1000)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('nabet_application_id', 'nabet_pay_rec_app_idx');
                $table->index('nabet_invoice_id', 'nabet_pay_rec_inv_idx');
            });

            $now = now();

            // Backfill existing paid NABET Applications
            if (Schema::hasTable('nabet_applications')) {
                $apps = DB::table('nabet_applications')
                    ->whereNull('deleted_at')
                    ->where('paid_amount', '>', 0)
                    ->get();

                foreach ($apps as $app) {
                    DB::table('nabet_payment_records')->insert([
                        'nabet_application_id' => $app->id,
                        'nabet_invoice_id'     => null,
                        'amount'               => $app->paid_amount,
                        'payment_mode'         => $app->payment_mode ?: 'Online Portal / NEFT / RTGS',
                        'transaction_date'     => $app->transaction_date,
                        'transaction_ref'      => $app->transaction_ref,
                        'remarks'              => $app->payment_remarks,
                        'created_by'           => $app->updated_by ?? $app->created_by,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                }
            }

            // Backfill existing paid NABET Invoices
            if (Schema::hasTable('nabet_invoices')) {
                $invs = DB::table('nabet_invoices')
                    ->whereNull('deleted_at')
                    ->where('paid_amount', '>', 0)
                    ->get();

                foreach ($invs as $inv) {
                    DB::table('nabet_payment_records')->insert([
                        'nabet_application_id' => null,
                        'nabet_invoice_id'     => $inv->id,
                        'amount'               => $inv->paid_amount,
                        'payment_mode'         => $inv->payment_mode ?: 'Online Portal / NEFT / RTGS',
                        'transaction_date'     => $inv->transaction_date ?? ($inv->invoice_date ?: null),
                        'transaction_ref'      => $inv->transaction_ref,
                        'remarks'              => $inv->notes,
                        'created_by'           => $inv->created_by,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nabet_payment_records');
    }
};
