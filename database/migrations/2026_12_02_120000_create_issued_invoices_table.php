<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every Proforma / Tax / Invoice that GTMS issues is stored with its own running
 * number (per type, per financial year). A reprint shows the same number, date
 * and amounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issued_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_type', 10);          // proforma | tax | taxbill
            $table->string('fy', 7);                     // 2026-27
            $table->unsignedInteger('seq');              // running number inside (type, fy)
            $table->string('invoice_no', 40)->unique();
            $table->string('source', 12);                // receipt | tracking
            $table->unsignedBigInteger('receipt_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('signature', 64)->nullable(); // tracking invoices: same selection + amounts = same invoice
            $table->date('invoice_date');
            $table->json('snapshot')->nullable();        // items and amounts as issued
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['invoice_type', 'fy', 'seq']);
            $table->unique(['receipt_id', 'invoice_type']);
            $table->index(['customer_id', 'invoice_type', 'signature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_invoices');
    }
};
