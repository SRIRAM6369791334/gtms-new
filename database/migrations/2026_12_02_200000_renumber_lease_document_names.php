<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lease Step 5 now numbers its documents 1 to 22 in one sequence
 * (GST and ID Proof are 10 and 11, the Lease Application folder runs 12 to 19, the Plan folder 20 to 22).
 * Documents saved earlier keep their old number in the name; this brings them in line, so Step 5, the dossier
 * and the review page show the same numbers.
 *
 * Only the name text changes, matched by the document slot (document_field_id). No file, status or
 * other data is touched. Custom documents (no slot) are left alone. Safe to run again.
 */
return new class extends Migration
{
    /** document slot id => name with its number */
    private array $names = [
        10 => '12. Lease application – signed, FMB, Plan',
        11 => '13. Affidavit – Income Tax',
        12 => '14. IT returns (If Applicable)',
        13 => '15. Affidavit – Mining Due',
        14 => '16. Affidavit – Mining Lease',
        15 => '17. Affidavit – 1.5 meter depth',
        16 => '18. Affidavit – Hill Areas',
        17 => '20. Plan Source File',
        18 => '21. KML File',
        19 => '22. Plan PDF',
        20 => '10. GST',
        21 => '11. ID Proof',
        22 => '19. Affidavit – Name Transfer',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('lease_documents') || !Schema::hasColumn('lease_documents', 'document_field_id')) {
            return;
        }
        foreach ($this->names as $slot => $name) {
            DB::table('lease_documents')
                ->where('document_field_id', $slot)
                ->where('document_name', '!=', $name)
                ->update(['document_name' => $name]);
        }
    }

    public function down(): void
    {
        // Names only; the previous numbering is not restored.
    }
};
