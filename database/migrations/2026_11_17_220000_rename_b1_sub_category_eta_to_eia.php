<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Category B1 stage 2 is the EIA (Environmental Impact Assessment), not "ETA".
 * Renames the stored sub category value and the word in old activity log text.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('environment_projects')->where('sub_category', 'ETA')->update(['sub_category' => 'EIA']);

        DB::table('activity_logs')
            ->where('description', 'like', '%ETA%')
            ->select('id', 'description')
            ->orderBy('id')
            ->each(function ($row) {
                $new = preg_replace('/\bETA\b/', 'EIA', (string) $row->description);
                if ($new !== $row->description) {
                    DB::table('activity_logs')->where('id', $row->id)->update(['description' => $new]);
                }
            });
    }

    public function down(): void
    {
        DB::table('environment_projects')->where('sub_category', 'EIA')->update(['sub_category' => 'ETA']);
    }
};
