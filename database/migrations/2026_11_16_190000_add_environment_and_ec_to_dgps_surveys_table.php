<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dgps_surveys', function (Blueprint $table) {
            if (!Schema::hasColumn('dgps_surveys', 'environment_project_id')) {
                $table->unsignedBigInteger('environment_project_id')->nullable()->after('mining_application_id')->index();
            }
            if (!Schema::hasColumn('dgps_surveys', 'ec_certificate_id')) {
                $table->unsignedBigInteger('ec_certificate_id')->nullable()->after('environment_project_id')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dgps_surveys', function (Blueprint $table) {
            if (Schema::hasColumn('dgps_surveys', 'environment_project_id')) {
                $table->dropColumn('environment_project_id');
            }
            if (Schema::hasColumn('dgps_surveys', 'ec_certificate_id')) {
                $table->dropColumn('ec_certificate_id');
            }
        });
    }
};
