<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Qty per line, printed on the Temp Tax "Invoice" format (Rate = Amount / Qty).
     */
    public function up(): void
    {
        Schema::table('temp_tax_invoice_items', function (Blueprint $table) {
            $table->decimal('qty', 10, 2)->default(1)->after('sac_code');
        });
    }

    public function down(): void
    {
        Schema::table('temp_tax_invoice_items', function (Blueprint $table) {
            $table->dropColumn('qty');
        });
    }
};
