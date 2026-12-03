<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** EC Certificate wizard: furthest step reached, so Resume opens there (not Step 1). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ec_certificates', 'current_step')) {
            Schema::table('ec_certificates', function (Blueprint $table) {
                $table->unsignedTinyInteger('current_step')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ec_certificates', function (Blueprint $table) {
            $table->dropColumn('current_step');
        });
    }
};
