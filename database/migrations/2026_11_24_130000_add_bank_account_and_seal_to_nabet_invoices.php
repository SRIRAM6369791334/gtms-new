<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standalone NABET Bank Accounts & Invoice Seal/Signature Support.
     * 100% isolated inside NABET module (zero coupling to GTMS Accounts).
     */
    public function up(): void
    {
        Schema::create('nabet_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name', 150);
            $table->string('account_name', 200);
            $table->string('account_number', 64);
            $table->string('ifsc_code', 32);
            $table->string('branch_name', 150)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::table('nabet_invoices', function (Blueprint $table) {
            $table->foreignId('nabet_bank_account_id')
                ->nullable()
                ->after('nabet_application_id')
                ->constrained('nabet_bank_accounts')
                ->nullOnDelete();
            $table->string('seal_mode', 20)->default('blank')->after('notes'); // blank | uploaded
            $table->string('seal_image_path', 500)->nullable()->after('seal_mode');
        });
    }

    public function down(): void
    {
        Schema::table('nabet_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nabet_bank_account_id');
            $table->dropColumn(['seal_mode', 'seal_image_path']);
        });
        Schema::dropIfExists('nabet_bank_accounts');
    }
};
