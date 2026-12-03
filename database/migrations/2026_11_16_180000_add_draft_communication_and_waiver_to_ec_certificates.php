<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EC Certificate wizard parity with Lease / Mining / EC / PPT:
 *  - saved as a DB draft (status "draft") from Step 1;
 *  - the applicant communication (email / phone / note) is recorded on the certificate;
 *  - "Free" (fee waived) payment status with quote + mandatory reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE ec_certificates MODIFY customer_id BIGINT UNSIGNED NULL');
        DB::statement("ALTER TABLE ec_certificates MODIFY payment_status ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");

        Schema::table('ec_certificates', function (Blueprint $table) {
            if (!Schema::hasColumn('ec_certificates', 'recipient_email')) {
                $table->string('recipient_email', 255)->nullable()->after('communication_type');
            }
            if (!Schema::hasColumn('ec_certificates', 'recipient_phone')) {
                $table->string('recipient_phone', 20)->nullable()->after('recipient_email');
            }
            if (!Schema::hasColumn('ec_certificates', 'communication_note')) {
                $table->text('communication_note')->nullable()->after('recipient_phone');
            }
            if (!Schema::hasColumn('ec_certificates', 'waived_amount')) {
                $table->decimal('waived_amount', 12, 2)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('ec_certificates', 'waiver_reason')) {
                $table->text('waiver_reason')->nullable()->after('waived_amount');
            }
            if (!Schema::hasColumn('ec_certificates', 'waived_by')) {
                $table->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
            }
            if (!Schema::hasColumn('ec_certificates', 'waived_at')) {
                $table->timestamp('waived_at')->nullable()->after('waived_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ec_certificates', function (Blueprint $table) {
            foreach (['waived_at', 'waived_by', 'waiver_reason', 'waived_amount', 'communication_note', 'recipient_phone', 'recipient_email'] as $col) {
                if (Schema::hasColumn('ec_certificates', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        DB::table('ec_certificates')->where('payment_status', 'free')->update(['payment_status' => 'paid']);
        DB::statement("ALTER TABLE ec_certificates MODIFY payment_status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
