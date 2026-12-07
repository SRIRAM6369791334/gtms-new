<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Category B2 Signed Reports checklist: add the signed copies that were missing.
 * B1 shares the folder but does not see these (EnvironmentProject::EXCLUDED_FIELDS).
 */
return new class extends Migration
{
    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'environment')->value('id') ?: 1;
        $now = now();
        $documentNames = [
            'NABET Certificate',
            'Baseline Studies Report',
            'Mining Plan Approved Letter',
            'Approved Mining Plan',
            '500m Radius Letter',
            'Hydrogeological Report',
            'VAO Letter',
            'KML',
        ];

        DB::transaction(function () use ($moduleId, $documentNames, $now) {
            DB::table('folders')->insertOrIgnore([
                'module_id' => $moduleId,
                'name' => 'Signed Reports',
                'sort_order' => 5,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $folderId = DB::table('folders')
                ->where('module_id', $moduleId)
                ->where('name', 'Signed Reports')
                ->lockForUpdate()
                ->value('id');

            $fields = DB::table('document_fields')->where('folder_id', $folderId);
            $sortOrder = (int) (clone $fields)->max('sort_order');

            foreach ($documentNames as $name) {
                if ((clone $fields)->where('name', $name)->exists()) {
                    continue;
                }

                DB::table('document_fields')->insert([
                    'folder_id' => $folderId,
                    'name' => $name,
                    'required' => false,
                    'sort_order' => ++$sortOrder,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Retain checklist fields that may already be linked to uploaded reports.
    }
};
