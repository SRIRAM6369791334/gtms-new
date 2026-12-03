<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EC intake wizard drafts (ENV-DRAFT-*): saved from Step 1, so project name
     * and district may still be empty; documents keep a per-project
     * Mandatory / Optional choice (NULL = follow the master field).
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE environment_projects MODIFY project_name VARCHAR(255) NULL');
        DB::statement('ALTER TABLE environment_projects MODIFY district_id BIGINT UNSIGNED NULL');

        Schema::table('environment_documents', function (Blueprint $table) {
            $table->boolean('is_mandatory')->nullable()->after('document_name');
        });
    }

    public function down(): void
    {
        Schema::table('environment_documents', function (Blueprint $table) {
            $table->dropColumn('is_mandatory');
        });
        DB::statement("UPDATE environment_projects SET project_name = '' WHERE project_name IS NULL");
        DB::statement('ALTER TABLE environment_projects MODIFY project_name VARCHAR(255) NOT NULL');
        // district_id stays nullable on rollback if drafts without a district exist
    }
};
