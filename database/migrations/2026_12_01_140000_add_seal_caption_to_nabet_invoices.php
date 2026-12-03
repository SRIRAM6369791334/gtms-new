<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One-line caption printed under the seal on the NABET invoice (e.g. "Authorized by GTMS").
     */
    public function up(): void
    {
        Schema::table('nabet_invoices', function (Blueprint $table) {
            $table->string('seal_caption', 120)->nullable()->after('seal_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('nabet_invoices', function (Blueprint $table) {
            $table->dropColumn('seal_caption');
        });
    }
};
