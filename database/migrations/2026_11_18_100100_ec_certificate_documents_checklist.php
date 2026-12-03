<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EC Certificate step 2: "Add Document" rows next to the signed certificate,
 * each Mandatory or Optional (Lease / EC Compliance parity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ec_certificate_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('ec_certificate_documents', 'is_mandatory')) {
                $table->boolean('is_mandatory')->default(false)->after('document_name');
            }
            if (!Schema::hasColumn('ec_certificate_documents', 'is_custom')) {
                $table->boolean('is_custom')->default(true)->after('is_mandatory');
            }
        });
        // a row can exist before its file is uploaded
        Schema::table('ec_certificate_documents', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('ec_certificate_documents', function (Blueprint $table) {
            $table->dropColumn(['is_mandatory', 'is_custom']);
        });
    }
};
