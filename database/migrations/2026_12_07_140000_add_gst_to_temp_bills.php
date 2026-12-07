<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional GST on a Temp Bill: off by default (old bills stay non-GST).
     * When ticked: SGST 9% + CGST 9% on the item subtotal.
     */
    public function up(): void
    {
        Schema::table('temp_bills', function (Blueprint $table) {
            $table->boolean('gst_applied')->default(false)->after('bank_ifsc_code');
            $table->decimal('gst_rate', 5, 2)->default(18)->after('gst_applied');
            $table->decimal('subtotal', 14, 2)->default(0)->after('gst_rate');
            $table->decimal('gst_amount', 14, 2)->default(0)->after('subtotal');
        });

        // Existing bills: subtotal = their (non-GST) total
        DB::table('temp_bills')->update(['subtotal' => DB::raw('total_amount')]);
    }

    public function down(): void
    {
        Schema::table('temp_bills', function (Blueprint $table) {
            $table->dropColumn(['gst_applied', 'gst_rate', 'subtotal', 'gst_amount']);
        });
    }
};
