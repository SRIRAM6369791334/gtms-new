<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('environment_projects', function (Blueprint $table) {
            if (!Schema::hasColumn('environment_projects', 'taluk')) {
                $table->string('taluk', 255)->nullable()->after('location');
            }
            if (!Schema::hasColumn('environment_projects', 'village')) {
                $table->string('village', 255)->nullable()->after('taluk');
            }
            if (!Schema::hasColumn('environment_projects', 'survey_numbers')) {
                $table->text('survey_numbers')->nullable()->after('village');
            }
            if (!Schema::hasColumn('environment_projects', 'area_extent_ha')) {
                $table->string('area_extent_ha', 50)->nullable()->after('survey_numbers');
            }
            if (!Schema::hasColumn('environment_projects', 'mineral_id')) {
                $table->unsignedBigInteger('mineral_id')->nullable()->after('area_extent_ha')->index();
            }
            if (!Schema::hasColumn('environment_projects', 'other_mineral_name')) {
                $table->string('other_mineral_name', 255)->nullable()->after('mineral_id');
            }
            if (!Schema::hasColumn('environment_projects', 'lease_tenure_value')) {
                $table->unsignedInteger('lease_tenure_value')->nullable()->after('other_mineral_name');
            }
            if (!Schema::hasColumn('environment_projects', 'lease_tenure_unit')) {
                $table->string('lease_tenure_unit', 20)->nullable()->after('lease_tenure_value');
            }
            if (!Schema::hasColumn('environment_projects', 'approved_mining_plan_no')) {
                $table->string('approved_mining_plan_no', 100)->nullable()->after('lease_tenure_unit');
            }
            if (!Schema::hasColumn('environment_projects', 'go_number')) {
                $table->string('go_number', 100)->nullable()->after('approved_mining_plan_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('environment_projects', function (Blueprint $table) {
            foreach ([
                'taluk', 'village', 'survey_numbers', 'area_extent_ha',
                'mineral_id', 'other_mineral_name', 'lease_tenure_value',
                'lease_tenure_unit', 'approved_mining_plan_no', 'go_number',
            ] as $col) {
                if (Schema::hasColumn('environment_projects', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
