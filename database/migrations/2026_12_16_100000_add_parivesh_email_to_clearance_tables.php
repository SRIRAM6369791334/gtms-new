<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('environment_projects') && !Schema::hasColumn('environment_projects', 'parivesh_email')) {
            Schema::table('environment_projects', function (Blueprint $table) {
                $table->string('parivesh_email', 255)->nullable()->after('contact_email');
            });
        }

        if (Schema::hasTable('ppt_applications') && !Schema::hasColumn('ppt_applications', 'parivesh_email')) {
            Schema::table('ppt_applications', function (Blueprint $table) {
                $table->string('parivesh_email', 255)->nullable()->after('mineral_id');
            });
        }

        if (Schema::hasTable('ec_certificates') && !Schema::hasColumn('ec_certificates', 'parivesh_email')) {
            Schema::table('ec_certificates', function (Blueprint $table) {
                $table->string('parivesh_email', 255)->nullable()->after('parivesh_app_no');
            });
        }

        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'parivesh_email')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('parivesh_email', 255)->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        foreach (['environment_projects', 'ppt_applications', 'ec_certificates', 'customers'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'parivesh_email')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->dropColumn('parivesh_email');
                });
            }
        }
    }
};
