<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * District Jurisdiction rows: hectares must also accept the revenue
 * Hectare.Are.SqM format (e.g. 1.25.20), which a DECIMAL column cannot hold.
 * Widen to VARCHAR(50); existing decimal values are kept (1.2500 -> 1.25).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lease_application_land_parcels')) {
            return;
        }
        if (Schema::getColumnType('lease_application_land_parcels', 'hectares') === 'varchar') {
            return;
        }

        DB::statement('ALTER TABLE `lease_application_land_parcels` MODIFY `hectares` VARCHAR(50) NULL');

        // Old decimal values: drop the padding zeros (1.2500 -> 1.25, 2.0000 -> 2)
        DB::statement("UPDATE `lease_application_land_parcels`
            SET `hectares` = TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM `hectares`))
            WHERE `hectares` LIKE '%.%' AND `hectares` NOT LIKE '%.%.%'");
    }

    public function down(): void
    {
        // Not reversed: Ha.Are.SqM values cannot be stored as DECIMAL.
    }
};
