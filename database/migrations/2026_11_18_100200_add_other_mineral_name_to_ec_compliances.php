<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** EC Compliance: mineral "Others" needs its name typed (Lease / Mining parity). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ec_compliances', 'other_mineral_name')) {
            Schema::table('ec_compliances', function (Blueprint $table) {
                $table->string('other_mineral_name')->nullable()->after('mineral_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ec_compliances', function (Blueprint $table) {
            $table->dropColumn('other_mineral_name');
        });
    }
};
