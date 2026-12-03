<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Allow dotted notation (e.g. 520.250.50 / Hectares.Ares.SqMeters) in area extent fields.
     */
    public function up(): void
    {
        if (Schema::hasTable('dgps_surveys')) {
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `lease_area_ha` VARCHAR(50) NULL");
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `surveyed_area_ha` VARCHAR(50) NULL");
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `area_discrepancy_ha` VARCHAR(50) NULL");
        }

        if (Schema::hasTable('drone_surveys')) {
            DB::statement("ALTER TABLE `drone_surveys` MODIFY COLUMN `lease_area` VARCHAR(50) NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('dgps_surveys')) {
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `lease_area_ha` DECIMAL(10,2) NULL");
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `surveyed_area_ha` DECIMAL(10,2) NULL");
            DB::statement("ALTER TABLE `dgps_surveys` MODIFY COLUMN `area_discrepancy_ha` DECIMAL(10,2) NULL");
        }

        if (Schema::hasTable('drone_surveys')) {
            DB::statement("ALTER TABLE `drone_surveys` MODIFY COLUMN `lease_area` DECIMAL(10,2) NULL");
        }
    }
};
