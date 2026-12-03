<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Drone survey Step 3: a "Shapefile" folder with two upload slots (Shapefile .shp / .zip and KML / KMZ).
 * Optional, so surveys that already exist are not blocked. Their rows are created when the survey is opened.
 */
return new class extends Migration
{
    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'drone')->value('id');
        if (!$moduleId) {
            return;
        }
        $folder = DB::table('folders')->where('module_id', $moduleId)->where('name', 'Shapefile')->first();
        if ($folder) {
            $folderId = $folder->id;
        } else {
            $folderId = DB::table('folders')->insertGetId([
                'module_id' => $moduleId, 'name' => 'Shapefile',
                'sort_order' => ((int) DB::table('folders')->where('module_id', $moduleId)->max('sort_order')) + 1,
                'status' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ([['Shapefile (.shp / .zip)', 1], ['KML / KMZ File', 2]] as [$name, $order]) {
            if (!DB::table('document_fields')->where('folder_id', $folderId)->where('name', $name)->exists()) {
                DB::table('document_fields')->insert([
                    'folder_id' => $folderId, 'nature_of_work_id' => null, 'name' => $name, 'required' => 0,
                    'sort_order' => $order, 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'drone')->value('id');
        $folder = $moduleId ? DB::table('folders')->where('module_id', $moduleId)->where('name', 'Shapefile')->first() : null;
        if ($folder) {
            DB::table('document_fields')->where('folder_id', $folder->id)->delete();
            DB::table('folders')->where('id', $folder->id)->delete();
        }
    }
};
