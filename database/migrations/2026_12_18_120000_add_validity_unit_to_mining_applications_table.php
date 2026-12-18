<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mining_applications') && !Schema::hasColumn('mining_applications', 'validity_unit')) {
            Schema::table('mining_applications', function (Blueprint $table) {
                $table->string('validity_unit', 15)->default('years')->after('validity_years');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mining_applications') && Schema::hasColumn('mining_applications', 'validity_unit')) {
            Schema::table('mining_applications', function (Blueprint $table) {
                $table->dropColumn('validity_unit');
            });
        }
    }
};
