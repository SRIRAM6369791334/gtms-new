<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Drone survey Step 1: link the EC (Environment) project and the issued EC certificate, like the DGPS survey. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drone_surveys', function (Blueprint $table) {
            if (!Schema::hasColumn('drone_surveys', 'environment_project_id')) {
                $table->unsignedBigInteger('environment_project_id')->nullable()->after('dgps_survey_no')->index();
            }
            if (!Schema::hasColumn('drone_surveys', 'ec_certificate_id')) {
                $table->unsignedBigInteger('ec_certificate_id')->nullable()->after('environment_project_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('drone_surveys', function (Blueprint $table) {
            foreach (['ec_certificate_id', 'environment_project_id'] as $c) {
                if (Schema::hasColumn('drone_surveys', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
