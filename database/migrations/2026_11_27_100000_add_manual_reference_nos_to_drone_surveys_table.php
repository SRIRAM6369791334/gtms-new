<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drone_surveys', function (Blueprint $table) {
            if (!Schema::hasColumn('drone_surveys', 'lease_application_no')) {
                $table->string('lease_application_no', 100)->nullable()->after('lease_application_id');
            }
            if (!Schema::hasColumn('drone_surveys', 'mining_application_no')) {
                $table->string('mining_application_no', 100)->nullable()->after('mining_application_id');
            }
            if (!Schema::hasColumn('drone_surveys', 'dgps_survey_no')) {
                $table->string('dgps_survey_no', 100)->nullable()->after('dgps_survey_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drone_surveys', function (Blueprint $table) {
            foreach (['lease_application_no', 'mining_application_no', 'dgps_survey_no'] as $col) {
                if (Schema::hasColumn('drone_surveys', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
