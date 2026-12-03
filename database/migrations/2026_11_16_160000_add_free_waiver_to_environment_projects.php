<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Free" (fee waived) payment status for Environment Clearance projects, same
 * shape as the lease (2026_11_14_000001) and mining (2026_11_14_000003) ones:
 * a free project stores product_value = paid_amount = pending_amount = 0 and
 * keeps the quoted value and the mandatory reason in waived_amount / waiver_reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('environment_projects')) {
            return;
        }

        DB::statement("ALTER TABLE `environment_projects` MODIFY `payment_status` ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");

        Schema::table('environment_projects', function (Blueprint $table) {
            if (!Schema::hasColumn('environment_projects', 'waived_amount')) {
                $table->decimal('waived_amount', 12, 2)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('environment_projects', 'waiver_reason')) {
                $table->text('waiver_reason')->nullable()->after('waived_amount');
            }
            if (!Schema::hasColumn('environment_projects', 'waived_by')) {
                $table->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
            }
            if (!Schema::hasColumn('environment_projects', 'waived_at')) {
                $table->timestamp('waived_at')->nullable()->after('waived_by');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('environment_projects')) {
            return;
        }

        Schema::table('environment_projects', function (Blueprint $table) {
            foreach (['waived_at', 'waived_by', 'waiver_reason', 'waived_amount'] as $col) {
                if (Schema::hasColumn('environment_projects', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        DB::table('environment_projects')->where('payment_status', 'free')->update(['payment_status' => 'paid']);
        DB::statement("ALTER TABLE `environment_projects` MODIFY `payment_status` ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
