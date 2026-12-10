<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * GST on top of an application's fee.
 *
 * An application's fee (product_value, set in its Payment step) is the value before GST. GST is
 * due on top of it: SGST 9% + CGST 9% unless application_gst holds other rates for that
 * application (changed on Record Payment; 0 + 0 = no GST). A payment goes to the fee first and
 * the rest to GST; payment_receipts.gst_amount is the GST part of that receipt (amount_paid is
 * the whole sum received, fee part + GST part).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('application_gst')) {
            Schema::create('application_gst', function (Blueprint $table) {
                $table->id();
                $table->string('application_type', 30); // lease, mining, environment, ppt, dgps, drone, ec, ec_compliance
                $table->unsignedBigInteger('application_id');
                $table->decimal('sgst_rate', 5, 2)->default(9.00);
                $table->decimal('cgst_rate', 5, 2)->default(9.00);
                $table->unsignedBigInteger('enabled_by')->nullable();
                $table->timestamps();
                $table->unique(['application_type', 'application_id']);
            });
        }

        if (!Schema::hasColumn('payment_receipts', 'gst_amount')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->decimal('gst_amount', 14, 2)->default(0)->after('amount_paid');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payment_receipts', 'gst_amount')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->dropColumn('gst_amount');
            });
        }
        Schema::dropIfExists('application_gst');
    }
};
