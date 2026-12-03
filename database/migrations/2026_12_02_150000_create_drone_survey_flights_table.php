<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drone survey Step 2: more than one flight (date, pilot, aircraft, altitude, GSD).
 * Additive: drone_surveys keeps the first flight in its own columns, so lists and reports keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('drone_survey_flights')) {
            return;
        }
        Schema::create('drone_survey_flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drone_survey_id')->constrained('drone_surveys')->cascadeOnDelete();
            $table->date('flight_date')->nullable();
            $table->string('drone_pilot_name', 255)->nullable();
            $table->string('pilot_rpc_no', 100)->nullable();
            $table->string('drone_uin_no', 100)->nullable();
            $table->string('drone_model', 255)->nullable();
            $table->decimal('altitude_meters', 10, 2)->nullable();
            $table->decimal('gsd_cm_px', 8, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['drone_survey_id', 'sort_order'], 'idx_drone_flight_order');
        });

        // Existing surveys: their single flight becomes the first row
        foreach (DB::table('drone_surveys')->where(function ($q) {
            $q->whereNotNull('flight_date')->orWhereNotNull('drone_pilot_name');
        })->get() as $s) {
            DB::table('drone_survey_flights')->insert([
                'drone_survey_id' => $s->id, 'flight_date' => $s->flight_date, 'drone_pilot_name' => $s->drone_pilot_name,
                'pilot_rpc_no' => $s->pilot_rpc_no, 'drone_uin_no' => $s->drone_uin_no, 'drone_model' => $s->drone_model,
                'altitude_meters' => $s->altitude_meters, 'gsd_cm_px' => $s->gsd_cm_px, 'sort_order' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drone_survey_flights');
    }
};
