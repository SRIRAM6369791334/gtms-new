<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** District Jurisdiction rows (Lease Step 1, PPT Step 2): add Taluk and Land Type. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['lease_application_land_parcels', 'ppt_application_land_parcels'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (!Schema::hasColumn($t, 'taluk')) {
                    $table->string('taluk', 255)->nullable()->after('district_id');
                }
                if (!Schema::hasColumn($t, 'land_type')) {
                    $table->string('land_type', 100)->nullable()->after('patta');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['lease_application_land_parcels', 'ppt_application_land_parcels'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                foreach (['taluk', 'land_type'] as $c) {
                    if (Schema::hasColumn($t, $c)) { $table->dropColumn($c); }
                }
            });
        }
    }
};
