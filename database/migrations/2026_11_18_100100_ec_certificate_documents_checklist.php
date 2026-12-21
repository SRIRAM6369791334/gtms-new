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
        if (!Schema::hasTable('ec_certificate_documents')) {
            Schema::create('ec_certificate_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ec_certificate_id')->constrained('ec_certificates')->cascadeOnDelete();
                $table->string('document_name');
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_type', 50)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('status', 30)->default('pending');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();

                $table->index('ec_certificate_id');
            });
        }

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
