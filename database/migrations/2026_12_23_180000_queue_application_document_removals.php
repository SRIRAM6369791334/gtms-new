<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_purges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('total');
            $table->unsignedInteger('missing')->default(0);
            $table->unsignedInteger('removed')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
        });
        Schema::table('application_trash_events', function (Blueprint $table) {
            $table->uuid('purge_id')->nullable()->index();
        });
        Schema::table('application_file_removals', function (Blueprint $table) {
            // Legacy paths have no captured identity. Never unlink them automatically.
            $table->uuid('purge_id')->nullable();
            $table->string('staged_name', 64)->nullable();
            $table->string('identity', 160)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('failure')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->index(['purge_id', 'available_at'], 'removal_due');
        });
    }

    public function down(): void
    {
        if (DB::table('application_file_removals')->whereNotNull('purge_id')->exists()) {
            throw new RuntimeException('Resolve all staged files before reverting this migration.');
        }
        Schema::table('application_file_removals', function (Blueprint $table) {
            $table->dropIndex('removal_due');
            $table->dropColumn(['purge_id', 'staged_name', 'identity', 'attempts', 'failure', 'available_at']);
        });
        Schema::table('application_trash_events', function (Blueprint $table) {
            $table->dropIndex(['purge_id']);
            $table->dropColumn('purge_id');
        });
        Schema::dropIfExists('application_purges');
    }
};
