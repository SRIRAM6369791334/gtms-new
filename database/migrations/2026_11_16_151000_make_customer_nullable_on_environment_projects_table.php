<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * An EC intake draft is saved from Step 1, before the applicant is entered.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE environment_projects MODIFY customer_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // left nullable: drafts without an applicant may exist
    }
};
