<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PPT application Step 2 "District Jurisdiction" rows (same as the Lease application):
 * one application can cover several districts / villages / survey numbers.
 *
 * Additive only: a new child table. ppt_applications.district_id and taluk_village
 * stay and keep the first row, so lists, ledger and reports keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ppt_application_land_parcels')) {
            return;
        }

        Schema::create('ppt_application_land_parcels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppt_application_id')->constrained('ppt_applications')->cascadeOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('village', 255)->nullable();
            $table->string('survey_number', 255)->nullable();
            $table->string('patta', 255)->nullable();
            $table->unsignedSmallInteger('lease_year')->nullable();
            $table->string('hectares', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['ppt_application_id', 'sort_order'], 'idx_ppt_parcel_app_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppt_application_land_parcels');
    }
};
