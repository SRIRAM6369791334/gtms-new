<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stockyard applications take the customer and mineral as free text
     * (typed manually in Step 2) instead of picking from the masters.
     */
    public function up(): void
    {
        Schema::table('mining_applications', function (Blueprint $table) {
            $table->string('stockyard_customer_name', 255)->nullable()->after('other_nature_of_work_name');
            $table->string('stockyard_mineral_name', 255)->nullable()->after('stockyard_customer_name');
        });
    }

    public function down(): void
    {
        Schema::table('mining_applications', function (Blueprint $table) {
            $table->dropColumn(['stockyard_customer_name', 'stockyard_mineral_name']);
        });
    }
};
