<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'environment')->value('id');
        $now = now();
        $documentNames = [
            'Covering Letter',
            'Front Page & Title Sheet',
            'Form-1 Application',
            'Pre-Feasibility Report (PFR)',
            'Statutory Undertaking Affidavit',
            'Checklist for Category B1 / B2 Appraisal',
            'SEAC Defense PPT Presentation',
            'Checklist',
            'Work Order',
            'Observation & Preparation Sheet',
            'Preparation Sheet',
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
            $sortOrder = (int) $fields->max('sort_order');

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
