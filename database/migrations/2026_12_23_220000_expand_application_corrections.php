<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['lease_applications', 'mining_applications', 'environment_projects', 'ppt_applications',
        'ec_certificates', 'ec_compliances', 'dgps_surveys', 'drone_surveys'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->longText('customer_corrections')->nullable());
        }
        Schema::table('application_edit_grants', fn (Blueprint $table) => $table->longText('draft')->nullable()->change());
        Schema::create('application_document_originals', function (Blueprint $table) {
            $table->id();
            $table->string('module', 32);
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('grant_id');
            $table->string('slot');
            $table->string('file_path', 500);
            $table->longText('metadata');
            $table->timestamp('created_at');
            $table->index(['module', 'application_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_document_originals');
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('customer_corrections'));
        }
        Schema::table('application_edit_grants', fn (Blueprint $table) => $table->text('draft')->nullable()->change());
    }
};
