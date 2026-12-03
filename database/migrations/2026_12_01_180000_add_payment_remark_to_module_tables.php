<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment step "Remark" for every module (same as Lease Step 7):
 * Mining Plan, Environment Clearance, EC Certificate, EC Compliance,
 * DGPS Survey, Drone Survey and PPT.
 * Additive only: one nullable column per table, no existing data touched.
 */
return new class extends Migration
{
    private array $tables = [
        'mining_applications',
        'environment_projects',
        'ec_certificates',
        'ec_compliances',
        'dgps_surveys',
        'drone_surveys',
        'ppt_applications',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || Schema::hasColumn($table, 'payment_remark')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table) {
                $col = $t->text('payment_remark')->nullable();
                if (Schema::hasColumn($table, 'payment_status')) {
                    $col->after('payment_status');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'payment_remark')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('payment_remark'));
            }
        }
    }
};
