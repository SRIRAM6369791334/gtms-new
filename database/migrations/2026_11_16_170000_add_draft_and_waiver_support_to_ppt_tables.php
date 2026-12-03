<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PPT wizard parity with Lease / Mining / EC:
 *  - the application is saved as a DB draft from Step 1, so client, project,
 *    district and mineral may still be empty;
 *  - documents keep a per-application Mandatory / Optional choice;
 *  - "Free" (fee waived) payment status with quote + mandatory reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE ppt_applications MODIFY customer_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE ppt_applications MODIFY project_name VARCHAR(255) NULL');
        DB::statement('ALTER TABLE ppt_applications MODIFY district_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE ppt_applications MODIFY mineral_id BIGINT UNSIGNED NULL');
        DB::statement("ALTER TABLE ppt_applications MODIFY payment_status ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");

        Schema::table('ppt_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('ppt_applications', 'waived_amount')) {
                $table->decimal('waived_amount', 12, 2)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('ppt_applications', 'waiver_reason')) {
                $table->text('waiver_reason')->nullable()->after('waived_amount');
            }
            if (!Schema::hasColumn('ppt_applications', 'waived_by')) {
                $table->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
            }
            if (!Schema::hasColumn('ppt_applications', 'waived_at')) {
                $table->timestamp('waived_at')->nullable()->after('waived_by');
            }
        });

        Schema::table('ppt_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('ppt_documents', 'is_mandatory')) {
                $table->boolean('is_mandatory')->nullable()->after('document_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ppt_documents', function (Blueprint $table) {
            if (Schema::hasColumn('ppt_documents', 'is_mandatory')) {
                $table->dropColumn('is_mandatory');
            }
        });
        Schema::table('ppt_applications', function (Blueprint $table) {
            foreach (['waived_at', 'waived_by', 'waiver_reason', 'waived_amount'] as $col) {
                if (Schema::hasColumn('ppt_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        DB::table('ppt_applications')->where('payment_status', 'free')->update(['payment_status' => 'paid']);
        DB::statement("ALTER TABLE ppt_applications MODIFY payment_status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
        // client / project / district / mineral stay nullable: drafts may exist
    }
};
