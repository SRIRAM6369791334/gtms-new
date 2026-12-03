<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lease application Step 1 "District Jurisdiction" rows: one application can
 * cover land in several districts / villages / survey numbers.
 *
 * Additive only: a new child table. lease_applications.district_id stays and
 * keeps the first row's district, so filters and reports keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lease_application_land_parcels')) {
            return;
        }

        Schema::create('lease_application_land_parcels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_application_id')->constrained('lease_applications')->cascadeOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('village', 255)->nullable();
            $table->string('survey_number', 255)->nullable();
            $table->string('patta', 255)->nullable();
            $table->unsignedSmallInteger('lease_year')->nullable();
            $table->decimal('hectares', 12, 4)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['lease_application_id', 'sort_order'], 'idx_lease_parcel_app_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_application_land_parcels');
    }
};
