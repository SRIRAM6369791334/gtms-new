<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-application Mandatory / Optional choice from the wizard's document
     * step. NULL = follow the master document field's `required` flag.
     */
    public function up(): void
    {
        Schema::table('mining_documents', function (Blueprint $table) {
            $table->boolean('is_mandatory')->nullable()->after('document_name');
        });
    }

    public function down(): void
    {
        Schema::table('mining_documents', function (Blueprint $table) {
            $table->dropColumn('is_mandatory');
        });
    }
};
