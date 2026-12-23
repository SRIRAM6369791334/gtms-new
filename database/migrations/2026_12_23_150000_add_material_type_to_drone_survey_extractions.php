<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drone_survey_extractions', function (Blueprint $table) {
            $table->string('material_type', 16)->default('extracted');
        });
    }

    public function down(): void
    {
        if (DB::table('drone_survey_extractions')->where('material_type', 'dumped')->exists()) {
            throw new RuntimeException('Cannot remove material_type while dumped minerals exist.');
        }
        Schema::table('drone_survey_extractions', function (Blueprint $table) {
            $table->dropColumn('material_type');
        });
    }
};
