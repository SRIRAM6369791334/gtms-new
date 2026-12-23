<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_edit_grants', function (Blueprint $table) {
            $table->id();
            $table->string('module', 32);
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('granted_by');
            $table->string('stage_key', 64);
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->text('draft')->nullable();
            $table->string('draft_base', 64)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['module', 'application_id', 'revoked_at', 'expires_at'], 'application_edit_record');
            $table->index(['user_id', 'module', 'expires_at'], 'application_edit_user');
        });
        Schema::create('application_edit_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grant_id')->constrained('application_edit_grants');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 32);
            $table->dateTime('expires_at');
            $table->longText('changes')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_edit_history');
        Schema::dropIfExists('application_edit_grants');
    }
};
