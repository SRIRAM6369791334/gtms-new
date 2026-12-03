<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drone survey Step 3: extracted material per mineral: volume (m³), bulk density and weight (MT = m³ x density).
 * Additive. drone_surveys.extracted_volume_cbm stays and holds the total volume, so lists and reports keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('drone_survey_extractions')) {
            return;
        }
        Schema::create('drone_survey_extractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drone_survey_id')->constrained('drone_surveys')->cascadeOnDelete();
            $table->string('mineral_name', 255)->nullable();
            $table->decimal('volume_cbm', 14, 3)->nullable();
            $table->decimal('bulk_density', 10, 4)->nullable();
            $table->decimal('volume_mt', 16, 3)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['drone_survey_id', 'sort_order'], 'idx_drone_extraction_order');
        });

        // Surveys that already have a volume: it becomes the first row (mineral and density were not recorded)
        foreach (DB::table('drone_surveys')->whereNotNull('extracted_volume_cbm')->where('extracted_volume_cbm', '>', 0)->get() as $s) {
            DB::table('drone_survey_extractions')->insert([
                'drone_survey_id' => $s->id, 'mineral_name' => null, 'volume_cbm' => $s->extracted_volume_cbm,
                'bulk_density' => null, 'volume_mt' => null, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drone_survey_extractions');
    }
};
