<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Pure standalone tables with zero foreign keys to customers, receipts, ledger, or applications.
     */
    public function up(): void
    {
        Schema::create('temp_proforma_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 100)->index();
            $table->date('invoice_date');
            $table->string('gstin', 50)->nullable();
            $table->string('pan', 30)->nullable();

            // Dynamic Consignee / Client Details (plain text, works for non-DB clients too)
            $table->string('consignee_name', 255);
            $table->text('consignee_address')->nullable();
            $table->string('consignee_district', 120)->nullable();
            $table->string('consignee_state', 120)->nullable();
            $table->string('consignee_gstin', 50)->nullable();

            // Work Order & Contact Details
            $table->string('work_order_via', 255)->nullable();
            $table->string('contact_person', 255)->nullable();
            $table->string('contact_no', 100)->nullable();

            // Subject & Quarry / Project Reference
            $table->text('subject')->nullable();
            $table->string('reference_mineral', 255)->nullable();
            $table->text('reference_details')->nullable();

            // Signatory & Remittance Bank Snapshot (fully editable)
            $table->string('reference_staff', 255)->nullable();
            $table->string('authorized_signatory_label', 255)->nullable();
            $table->string('bank_account_name', 255)->nullable();
            $table->string('bank_account_number', 100)->nullable();
            $table->string('bank_name_branch', 255)->nullable();
            $table->string('bank_ifsc_code', 50)->nullable();

            // Totals
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->string('amount_in_words', 500)->nullable();
            $table->text('notes')->nullable();

            // Plain scalar audit IDs (no foreign key constraints)
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('temp_proforma_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temp_proforma_invoice_id')
                ->constrained('temp_proforma_invoices')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('service_title', 255)->nullable();
            $table->string('sac_code', 50)->nullable();
            $table->string('item_ref', 255)->nullable();
            $table->text('description_bullets');
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temp_proforma_invoice_items');
        Schema::dropIfExists('temp_proforma_invoices');
    }
};
