<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('lease_applications') && !Schema::hasColumn('lease_applications', 'applicant_type_id')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->foreignId('applicant_type_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('applicant_types')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'applicant_type_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->foreignId('applicant_type_id')
                    ->nullable()
                    ->after('company_name')
                    ->constrained('applicant_types')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lease_applications') && Schema::hasColumn('lease_applications', 'applicant_type_id')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->dropForeign(['applicant_type_id']);
                $table->dropColumn('applicant_type_id');
            });
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'applicant_type_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropForeign(['applicant_type_id']);
                $table->dropColumn('applicant_type_id');
            });
        }
    }
};
