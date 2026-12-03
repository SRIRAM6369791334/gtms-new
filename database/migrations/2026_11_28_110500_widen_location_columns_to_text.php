<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['environment_projects', 'dgps_surveys', 'drone_surveys'];

    public function up(): void
    {
        foreach ($this->tables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'location')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->text('location')->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'location')) {
                DB::table($tbl)
                    ->whereRaw('CHAR_LENGTH(location) > 255')
                    ->update(['location' => DB::raw('LEFT(location, 255)')]);

                Schema::table($tbl, function (Blueprint $table) {
                    $table->string('location', 255)->nullable()->change();
                });
            }
        }
    }
};
