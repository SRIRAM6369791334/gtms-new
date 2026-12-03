<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('payment_receipts', 'bank_account_id')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->foreignId('bank_account_id')
                    ->nullable()
                    ->after('payment_mode')
                    ->constrained('bank_accounts')
                    ->nullOnDelete();
            });

            // Set default bank account (Indian Overseas Bank) for existing receipts
            $defaultBank = DB::table('bank_accounts')->where('is_default', true)->first()
                ?? DB::table('bank_accounts')->first();

            if ($defaultBank) {
                DB::table('payment_receipts')
                    ->whereNull('bank_account_id')
                    ->update(['bank_account_id' => $defaultBank->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('payment_receipts', 'bank_account_id')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            });
        }
    }
};
