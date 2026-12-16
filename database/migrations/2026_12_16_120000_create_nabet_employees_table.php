<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nabet_employees')) {
            Schema::create('nabet_employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nabet_application_id')
                    ->constrained('nabet_applications')
                    ->cascadeOnDelete();
                $table->string('employee_name', 150);
                $table->string('designation', 120)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['nabet_application_id', 'sort_order'], 'nabet_emp_app_sort_idx');
            });
        }

        if (Schema::hasTable('nabet_documents') && !Schema::hasColumn('nabet_documents', 'nabet_employee_id')) {
            Schema::table('nabet_documents', function (Blueprint $table) {
                $table->foreignId('nabet_employee_id')
                    ->nullable()
                    ->after('nc_record_id')
                    ->constrained('nabet_employees')
                    ->nullOnDelete();

                $table->index(['nabet_application_id', 'nabet_employee_id'], 'nabet_docs_app_emp_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nabet_documents') && Schema::hasColumn('nabet_documents', 'nabet_employee_id')) {
            Schema::table('nabet_documents', function (Blueprint $table) {
                $table->dropForeign(['nabet_employee_id']);
                $table->dropIndex('nabet_docs_app_emp_idx');
                $table->dropColumn('nabet_employee_id');
            });
        }

        Schema::dropIfExists('nabet_employees');
    }
};
