<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standalone GTMS NABET Accreditation Module Schema.
     * Completely isolated from all other GTMS modules (zero cross-module foreign keys).
     */
    public function up(): void
    {
        // 1. Master NABET Application (Steps 1, 2, 8, 9)
        Schema::create('nabet_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 50)->unique();
            $table->string('common_id', 64)->nullable()->unique();

            // Step 1: Category Selection
            $table->string('category_code', 16)->default('EIA')->index(); // EIA | AEA
            $table->string('category_name', 150)->default('QCI–NABET EIA Consultant Organization');

            // Step 2: Organization Details
            $table->string('organization_name', 255)->nullable();
            $table->string('accreditation_ref', 120)->nullable();
            $table->string('headquarters_location', 255)->nullable();
            $table->longText('organization_details_html')->nullable();

            // Step 3: Active Selected Assessment Pointer (linked below after table creation)
            $table->unsignedBigInteger('selected_assessment_id')->nullable();

            // Step 8: Payment Details (Standalone — decoupled from Accounts module)
            $table->decimal('applicable_amount', 12, 2)->nullable();
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('payment_mode', 100)->nullable();
            $table->string('payment_status', 32)->default('pending')->index(); // pending | partial | paid
            $table->string('transaction_ref', 120)->nullable();
            $table->date('transaction_date')->nullable();
            $table->text('payment_remarks')->nullable();

            // Step 9 & Workflow State
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->string('status', 32)->default('draft')->index(); // draft | under_assessment | nc_open | accredited | archived
            $table->boolean('declaration_accepted')->default(false);
            $table->timestamp('submitted_at')->nullable();

            // Lightweight audit user IDs (no cross-module FK constraint)
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Step 3: Assessment Process (Separate RA & SA Records)
        Schema::create('nabet_assessment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_application_id')
                ->constrained('nabet_applications')
                ->cascadeOnDelete();
            $table->string('record_type', 8)->index(); // RA | SA
            $table->unsignedInteger('serial_number');
            $table->string('label', 64); // e.g., RA-1, SA-2
            $table->string('status', 32)->default('recorded'); // recorded | active | completed
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['nabet_application_id', 'record_type', 'serial_number'], 'nabet_assess_app_type_serial_uq');
        });

        // Add self-contained FK from nabet_applications.selected_assessment_id -> nabet_assessment_records.id
        Schema::table('nabet_applications', function (Blueprint $table) {
            $table->foreign('selected_assessment_id', 'nabet_app_selected_assess_fk')
                ->references('id')
                ->on('nabet_assessment_records')
                ->nullOnDelete();
        });

        // 3. Step 6: Organizational Document Repository Master (Exact 50 GTMS-F Folders)
        Schema::create('nabet_repository_folders', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('serial_no')->unique(); // 1..50 continuous numbering
            $table->string('category_code', 4)->index(); // A | B | C | D | E
            $table->string('category_name', 120);
            $table->string('category_color', 16)->default('#1d4ed8');
            $table->string('folder_code', 32)->index(); // Non-unique: GTMS-F-02B intentionally appears for 03 & 04
            $table->string('folder_name', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Step 5: Non-Conformity (NC) & NC Reply Tracking
        Schema::create('nabet_nc_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_application_id')
                ->constrained('nabet_applications')
                ->cascadeOnDelete();
            $table->string('nc_code', 32); // e.g., NC-01
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('open')->index(); // open | reply_submitted | verified
            $table->date('raised_date')->nullable();
            $table->date('replied_date')->nullable();
            $table->date('verified_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['nabet_application_id', 'nc_code'], 'nabet_nc_app_code_uq');
        });

        // 5. Unified Multi-Attachment Document Vault (Steps 4, 5, 6, 7)
        Schema::create('nabet_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_application_id')
                ->constrained('nabet_applications')
                ->cascadeOnDelete();

            // Section discriminator: application_doc | nc_doc | nc_reply | repository | result_certificate
            $table->string('section', 32)->index();

            // Step 4 category key: resume_ih | resume_emp | certs_appt | personal_resume | eia_resume | field_photos | field_log
            $table->string('category_key', 64)->nullable()->index();

            // Step 6 repository folder link
            $table->foreignId('repository_folder_id')
                ->nullable()
                ->constrained('nabet_repository_folders')
                ->nullOnDelete();

            // Step 5 NC thread link (for both nc_doc and nc_reply)
            $table->foreignId('nc_record_id')
                ->nullable()
                ->constrained('nabet_nc_records')
                ->cascadeOnDelete();

            $table->string('document_title', 255);
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime_type', 128)->nullable();

            // Dossier Scrutiny Tracking
            $table->string('scrutiny_status', 32)->default('pending')->index(); // pending | verified | flagged
            $table->text('scrutiny_remarks')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['nabet_application_id', 'section'], 'nabet_docs_app_section_idx');
        });

        // 6. Dossier Activity / Audit Trail (Standalone)
        Schema::create('nabet_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_application_id')
                ->constrained('nabet_applications')
                ->cascadeOnDelete();
            $table->string('action', 64)->index();
            $table->string('title', 255);
            $table->text('details')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nabet_activity_logs');
        Schema::dropIfExists('nabet_documents');
        Schema::dropIfExists('nabet_nc_records');
        Schema::dropIfExists('nabet_repository_folders');

        if (Schema::hasTable('nabet_applications')) {
            Schema::table('nabet_applications', function (Blueprint $table) {
                $table->dropForeign('nabet_app_selected_assess_fk');
            });
        }

        Schema::dropIfExists('nabet_assessment_records');
        Schema::dropIfExists('nabet_applications');
    }
};
