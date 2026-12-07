<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PPT checklist:
 *  - "CER Affidavit" is no longer used: the master entry is switched off (not deleted,
 *    so an already uploaded file is kept) and its empty slots are removed.
 *  - "Environmental Clearance" is now "Terms of Reference" (master entry and every slot).
 */
return new class extends Migration
{
    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }
        $now = now();

        DB::transaction(function () use ($moduleId, $now) {
            $cer = DB::table('folders')->where('module_id', $moduleId)->where('name', 'CER Affidavit')->first();
            if ($cer) {
                DB::table('folders')->where('id', $cer->id)->update(['status' => 0, 'updated_at' => $now]);
                DB::table('ppt_documents')->where('folder_id', $cer->id)->whereNull('file_path')->whereNull('deleted_at')
                    ->update(['deleted_at' => $now, 'updated_at' => $now]);
            }

            $ec = DB::table('folders')->where('module_id', $moduleId)->where('name', 'Environmental Clearance')->first();
            if ($ec) {
                DB::table('folders')->where('id', $ec->id)->update(['name' => 'Terms of Reference', 'updated_at' => $now]);
                DB::table('ppt_documents')->where('folder_id', $ec->id)->where('document_name', 'Environmental Clearance')
                    ->update(['document_name' => 'Terms of Reference', 'updated_at' => $now]);
            }
        });
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }
        $now = now();
        DB::table('folders')->where('module_id', $moduleId)->where('name', 'CER Affidavit')->update(['status' => 1, 'updated_at' => $now]);
        $tor = DB::table('folders')->where('module_id', $moduleId)->where('name', 'Terms of Reference')->first();
        if ($tor) {
            DB::table('folders')->where('id', $tor->id)->update(['name' => 'Environmental Clearance', 'updated_at' => $now]);
            DB::table('ppt_documents')->where('folder_id', $tor->id)->where('document_name', 'Terms of Reference')
                ->update(['document_name' => 'Environmental Clearance', 'updated_at' => $now]);
        }
    }
};
