<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "WORK AUTHORIZED BY" row of the Tax Invoice (TI) layout.
     */
    public function up(): void
    {
        Schema::table('temp_tax_invoices', function (Blueprint $table) {
            $table->text('work_authorized_by')->nullable()->after('consignee_gstin');
        });
    }

    public function down(): void
    {
        Schema::table('temp_tax_invoices', function (Blueprint $table) {
            $table->dropColumn('work_authorized_by');
        });
    }
};
