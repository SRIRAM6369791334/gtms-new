<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data repair. Moving a Lease to Mining used to seed the checklist of a guessed
 * Nature of Work (Mining Plan, 42 mandatory documents). When the user then
 * picked another Nature of Work (e.g. Stockyard) and marked documents Optional,
 * those old empty rows stayed Mandatory and Stage 6.3 never unlocked.
 *
 * Removes only EMPTY checklist rows (no file) whose document field belongs to a
 * different Nature of Work than the application. Rows with files are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('mining_documents as d')
            ->join('mining_applications as a', 'a.id', '=', 'd.mining_application_id')
            ->join('document_fields as f', 'f.id', '=', 'd.document_field_id')
            ->whereNull('d.file_path')
            ->whereNotNull('a.nature_of_work_id')
            ->whereNotNull('f.nature_of_work_id')
            ->whereColumn('f.nature_of_work_id', '!=', 'a.nature_of_work_id')
            ->pluck('d.id');

        foreach ($ids->chunk(500) as $chunk) {
            DB::table('mining_documents')->whereIn('id', $chunk->all())->delete();
        }
    }

    public function down(): void
    {
        // Removed rows were empty placeholders of the wrong Nature of Work; nothing to restore.
    }
};
