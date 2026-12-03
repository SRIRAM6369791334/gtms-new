<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the 5 mandatory PPT document folders/fields:
     * PPT, Radius KML, Salient Features, Drone Video / Photos, SEIAA ADS & Reply.
     */
    private const ORDERED_SLOTS = [
        ['name' => 'Documents', 'mandatory' => false],
        ['name' => 'PPT', 'mandatory' => true],
        ['name' => 'Radius KML', 'mandatory' => true],
        ['name' => 'Salient Features', 'mandatory' => true],
        ['name' => 'Drone Video / Photos', 'mandatory' => true],
        ['name' => 'EDS & EDS Reply', 'mandatory' => false],
        ['name' => 'Demand Note & Challan', 'mandatory' => false],
        ['name' => 'File Number Details', 'mandatory' => false],
        ['name' => 'SEAC Agenda', 'mandatory' => false],
        ['name' => 'SEAC Minutes', 'mandatory' => false],
        ['name' => 'ADS & ADS Reply', 'mandatory' => false],
        ['name' => 'CER Affidavit', 'mandatory' => false],
        ['name' => 'SEIAA Agenda', 'mandatory' => false],
        ['name' => 'SEIAA Minutes', 'mandatory' => false],
        ['name' => 'SEIAA ADS & Reply', 'mandatory' => true],
        ['name' => 'Environmental Clearance', 'mandatory' => false],
    ];

    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }

        $now = now();
        foreach (self::ORDERED_SLOTS as $idx => $slot) {
            $sort = $idx + 1;
            $folderId = DB::table('folders')
                ->where('module_id', $moduleId)
                ->where('name', $slot['name'])
                ->value('id');

            if ($folderId) {
                DB::table('folders')->where('id', $folderId)->update([
                    'sort_order' => $sort,
                    'status'     => 1,
                    'updated_at' => $now,
                ]);
            } else {
                $folderId = DB::table('folders')->insertGetId([
                    'module_id'  => $moduleId,
                    'name'       => $slot['name'],
                    'sort_order' => $sort,
                    'status'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($slot['mandatory']) {
                $exists = DB::table('document_fields')
                    ->where('folder_id', $folderId)
                    ->where('name', $slot['name'])
                    ->exists();
                if (!$exists) {
                    DB::table('document_fields')->insert([
                        'folder_id'  => $folderId,
                        'name'       => $slot['name'],
                        'required'   => 1,
                        'sort_order' => 1,
                        'status'     => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('document_fields')
                        ->where('folder_id', $folderId)
                        ->where('name', $slot['name'])
                        ->update(['required' => 1, 'status' => 1, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }

        $addedNames = ['PPT', 'Radius KML', 'Salient Features', 'Drone Video / Photos', 'SEIAA ADS & Reply'];
        $addedFolderIds = DB::table('folders')
            ->where('module_id', $moduleId)
            ->whereIn('name', $addedNames)
            ->pluck('id');

        if ($addedFolderIds->isNotEmpty()) {
            DB::table('document_fields')->whereIn('folder_id', $addedFolderIds)->delete();
            DB::table('folders')->whereIn('id', $addedFolderIds)->delete();
        }

        $orig = [
            'Documents', 'EDS & EDS Reply', 'Demand Note & Challan', 'File Number Details',
            'SEAC Agenda', 'SEAC Minutes', 'ADS & ADS Reply', 'CER Affidavit',
            'SEIAA Agenda', 'SEIAA Minutes', 'Environmental Clearance',
        ];
        foreach ($orig as $idx => $name) {
            DB::table('folders')
                ->where('module_id', $moduleId)
                ->where('name', $name)
                ->update(['sort_order' => $idx + 1]);
        }
    }
};
