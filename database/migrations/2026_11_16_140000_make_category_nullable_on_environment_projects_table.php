<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A project moved from a Mining Plan starts as a draft with no category;
     * the user picks B1 / B2 when resuming it in the EC wizard.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE environment_projects MODIFY category ENUM('B1','B2') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE environment_projects SET category = 'B2' WHERE category IS NULL");
        DB::statement("ALTER TABLE environment_projects MODIFY category ENUM('B1','B2') NOT NULL DEFAULT 'B2'");
    }
};
