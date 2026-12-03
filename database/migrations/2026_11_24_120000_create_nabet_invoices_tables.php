<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standalone NABET Invoice Sub-Module Schema.
     * 100% isolated from GTMS Accounts / Quotations / Payments modules.
     */
    public function up(): void
    {
        Schema::create('nabet_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_application_id')
                ->constrained('nabet_applications')
                ->cascadeOnDelete();

            $table->string('invoice_no', 50)->unique();
            $table->string('invoice_type', 32)->default('tax_invoice')->index(); // tax_invoice | proforma_invoice
            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            $table->string('bill_to_name', 255);
            $table->string('bill_to_gstin', 32)->nullable();
            $table->text('bill_to_address')->nullable();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->boolean('is_interstate')->default(false);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->string('status', 32)->default('unpaid')->index(); // draft | unpaid | partial | paid

            $table->string('payment_mode', 100)->nullable();
            $table->string('transaction_ref', 120)->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('nabet_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nabet_invoice_id')
                ->constrained('nabet_invoices')
                ->cascadeOnDelete();
            $table->string('description', 255);
            $table->string('sac_code', 32)->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nabet_invoice_items');
        Schema::dropIfExists('nabet_invoices');
    }
};
