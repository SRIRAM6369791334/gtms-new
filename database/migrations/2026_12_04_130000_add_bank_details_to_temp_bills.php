<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account Details (remittance bank snapshot) printed on the Temp Bill, as on the Temp Proforma.
     */
    public function up(): void
    {
        Schema::table('temp_bills', function (Blueprint $table) {
            $table->string('bank_account_name', 255)->nullable()->after('authorized_signatory_label');
            $table->string('bank_account_number', 100)->nullable()->after('bank_account_name');
            $table->string('bank_name_branch', 255)->nullable()->after('bank_account_number');
            $table->string('bank_ifsc_code', 50)->nullable()->after('bank_name_branch');
        });
    }

    public function down(): void
    {
        Schema::table('temp_bills', function (Blueprint $table) {
            $table->dropColumn(['bank_account_name', 'bank_account_number', 'bank_name_branch', 'bank_ifsc_code']);
        });
    }
};
