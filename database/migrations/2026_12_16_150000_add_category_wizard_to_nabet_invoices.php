<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nabet_invoices')) {
            // Make nabet_application_id nullable so Annual / Training Program / Other invoices
            // can exist standalone without requiring a NABET Application link.
            DB::statement('ALTER TABLE `nabet_invoices` MODIFY `nabet_application_id` BIGINT UNSIGNED NULL');

            Schema::table('nabet_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('nabet_invoices', 'invoice_category')) {
                    $table->string('invoice_category', 40)->nullable()->after('invoice_type')->index();
                }
                if (!Schema::hasColumn('nabet_invoices', 'invoice_title')) {
                    $table->string('invoice_title', 255)->nullable()->after('invoice_category');
                }
                if (!Schema::hasColumn('nabet_invoices', 'transaction_date')) {
                    $table->date('transaction_date')->nullable()->after('transaction_ref');
                }
                if (!Schema::hasColumn('nabet_invoices', 'current_step')) {
                    $table->unsignedTinyInteger('current_step')->default(1)->after('notes');
                }
                if (!Schema::hasColumn('nabet_invoices', 'declaration_accepted')) {
                    $table->boolean('declaration_accepted')->default(false)->after('current_step');
                }
            });
        }

        if (!Schema::hasTable('nabet_invoice_documents')) {
            Schema::create('nabet_invoice_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nabet_invoice_id')
                    ->constrained('nabet_invoices')
                    ->cascadeOnDelete();
                $table->string('document_title', 255);
                $table->string('file_name', 255);
                $table->string('file_path', 500);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('nabet_invoice_id', 'nabet_inv_docs_inv_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nabet_invoice_documents');

        if (Schema::hasTable('nabet_invoices')) {
            Schema::table('nabet_invoices', function (Blueprint $table) {
                $cols = array_filter([
                    Schema::hasColumn('nabet_invoices', 'invoice_category') ? 'invoice_category' : null,
                    Schema::hasColumn('nabet_invoices', 'invoice_title') ? 'invoice_title' : null,
                    Schema::hasColumn('nabet_invoices', 'transaction_date') ? 'transaction_date' : null,
                    Schema::hasColumn('nabet_invoices', 'current_step') ? 'current_step' : null,
                    Schema::hasColumn('nabet_invoices', 'declaration_accepted') ? 'declaration_accepted' : null,
                ]);
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
