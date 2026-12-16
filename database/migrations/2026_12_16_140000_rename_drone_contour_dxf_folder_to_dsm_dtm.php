<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('folders') || !Schema::hasTable('modules')) {
            return;
        }

        $droneModuleId = DB::table('modules')->where('code', 'drone')->value('id');
        if (!$droneModuleId) {
            return;
        }

        $existsNew = DB::table('folders')
            ->where('module_id', $droneModuleId)
            ->where('name', 'DSM & DTM')
            ->exists();

        if (!$existsNew) {
            DB::table('folders')
                ->where('module_id', $droneModuleId)
                ->where('name', 'Contour DXF')
                ->update([
                    'name'       => 'DSM & DTM',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('folders') || !Schema::hasTable('modules')) {
            return;
        }

        $droneModuleId = DB::table('modules')->where('code', 'drone')->value('id');
        if (!$droneModuleId) {
            return;
        }

        $existsOld = DB::table('folders')
            ->where('module_id', $droneModuleId)
            ->where('name', 'Contour DXF')
            ->exists();

        if (!$existsOld) {
            DB::table('folders')
                ->where('module_id', $droneModuleId)
                ->where('name', 'DSM & DTM')
                ->update([
                    'name'       => 'Contour DXF',
                    'updated_at' => now(),
                ]);
        }
    }
};
