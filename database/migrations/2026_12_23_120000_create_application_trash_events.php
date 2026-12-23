<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_trash_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch')->index();
            $table->string('module', 32);
            $table->unsignedBigInteger('record_id');
            $table->string('reference');
            $table->string('status')->nullable();
            $table->string('action', 16);
            $table->boolean('in_trash')->default(false);
            $table->unsignedBigInteger('actor_id');
            $table->text('reason');
            $table->timestamp('created_at');
            $table->index(['module', 'record_id', 'in_trash']);
        });
        Schema::create('application_file_removals', function (Blueprint $table) {
            $table->id();
            $table->text('path');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_file_removals');
        Schema::dropIfExists('application_trash_events');
    }
};
