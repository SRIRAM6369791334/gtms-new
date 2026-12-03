<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Others" mineral needs a typed name (Lease / Mining parity).
     */
    public function up(): void
    {
        Schema::table('ppt_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('ppt_applications', 'other_mineral_name')) {
                $table->string('other_mineral_name', 255)->nullable()->after('mineral_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ppt_applications', function (Blueprint $table) {
            if (Schema::hasColumn('ppt_applications', 'other_mineral_name')) {
                $table->dropColumn('other_mineral_name');
            }
        });
    }
};
