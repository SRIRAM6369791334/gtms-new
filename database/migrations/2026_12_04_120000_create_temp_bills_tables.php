<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standalone Temp Bills (no GST): same flow as Temp Proforma Invoices, with zero
     * foreign keys to customers, receipts, ledger or applications.
     */
    public function up(): void
    {
        Schema::create('temp_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no', 100)->index();
            $table->date('bill_date');
            $table->string('gstin', 50)->nullable();
            $table->string('pan', 30)->nullable();

            // Consignee / client details (plain text, works for non-DB clients too)
            $table->string('consignee_name', 255);
            $table->text('consignee_address')->nullable();
            $table->string('consignee_district', 120)->nullable();
            $table->string('consignee_state', 120)->nullable();
            $table->string('consignee_gstin', 50)->nullable();

            // Work order & contact details
            $table->string('work_order_via', 255)->nullable();
            $table->string('contact_person', 255)->nullable();
            $table->string('contact_no', 100)->nullable();

            // Subject & quarry / project reference
            $table->text('subject')->nullable();
            $table->string('reference_mineral', 255)->nullable();
            $table->text('reference_details')->nullable();

            // Signatory
            $table->string('reference_staff', 255)->nullable();
            $table->string('authorized_signatory_label', 255)->nullable();

            // Total (no GST on a bill)
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('amount_in_words', 500)->nullable();
            $table->text('notes')->nullable();

            // Plain scalar audit IDs (no foreign key constraints)
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('temp_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temp_bill_id')
                ->constrained('temp_bills')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->text('description_bullets');
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temp_bill_items');
        Schema::dropIfExists('temp_bills');
    }
};
