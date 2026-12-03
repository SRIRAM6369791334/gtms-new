<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('plan_types')
            ->where('id', 3)
            ->orWhereRaw("TRIM(name) = 'Plan Drawing'")
            ->update([
                'name'       => 'Modified Mining Plan',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('plan_types')
            ->where('id', 3)
            ->update([
                'name'       => 'Plan Drawing',
                'updated_at' => now(),
            ]);
    }
};
