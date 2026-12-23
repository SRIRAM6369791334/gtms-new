<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const INDEX = 'lease_applications_application_no_unique';
    private const ALLOW_DUPLICATES = false;

    public function up(): void
    {
        if (!self::ALLOW_DUPLICATES) {
            throw new RuntimeException('Review only. Removing this guard allows duplicate official and draft numbers.');
        }
        Schema::table('lease_applications', fn (Blueprint $table) => $table->dropUnique(self::INDEX));
    }

    public function down(): void
    {
        Schema::table('lease_applications', fn (Blueprint $table) => $table->unique('application_no', self::INDEX));
    }
};
