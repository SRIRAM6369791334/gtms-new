<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PPT revision loop: after the SEAC / SEIAA Agenda is uploaded, the PPT
 * department can send the application back to Mining or EC (Environment) for
 * corrections. The same records are reopened (no new applications); these
 * columns remember who is holding the file and why.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppt_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('ppt_applications', 'revision_target')) {
                // null = with PPT; 'mining' / 'environment' = sent back for revision
                $table->string('revision_target', 20)->nullable()->after('status_notes');
                $table->text('revision_reason')->nullable()->after('revision_target');
                $table->unsignedTinyInteger('revision_resume_step')->nullable()->after('revision_reason');
                $table->unsignedInteger('revision_count')->default(0)->after('revision_resume_step');
                $table->timestamp('revision_sent_at')->nullable()->after('revision_count');
            }
        });

        foreach (['mining_applications', 'environment_projects'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'revision_ppt_id')) {
                    // PPT application that sent this record back for revision (null = no open revision)
                    $table->unsignedBigInteger('revision_ppt_id')->nullable()->after('status_notes');
                    $table->text('revision_reason')->nullable()->after('revision_ppt_id');
                    $table->timestamp('revision_opened_at')->nullable()->after('revision_reason');
                    $table->index('revision_ppt_id');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('ppt_applications', function (Blueprint $table) {
            $table->dropColumn(['revision_target', 'revision_reason', 'revision_resume_step', 'revision_count', 'revision_sent_at']);
        });
        foreach (['mining_applications', 'environment_projects'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['revision_ppt_id']);
                $table->dropColumn(['revision_ppt_id', 'revision_reason', 'revision_opened_at']);
            });
        }
    }
};
