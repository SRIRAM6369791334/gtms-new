<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lease Step 7 (Payment): free-text remark about the advance / payment.
 * Additive only: one nullable column, no existing data touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('lease_applications', 'payment_remark')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->text('payment_remark')->nullable()->after('payment_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lease_applications', 'payment_remark')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->dropColumn('payment_remark');
            });
        }
    }
};
