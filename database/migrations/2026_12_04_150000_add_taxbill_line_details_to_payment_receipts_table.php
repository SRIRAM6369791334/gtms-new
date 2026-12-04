<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('payment_receipts', 'taxbill_line_details')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->json('taxbill_line_details')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('payment_receipts', function (Blueprint $table) {
            $table->dropColumn('taxbill_line_details');
        });
    }
};
