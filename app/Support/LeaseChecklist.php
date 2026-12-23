<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Both the lease intake and granted edits use the same checklist identifiers.
final class LeaseChecklist
{
    // These are checklist groups used by the original UI, not database primary keys.
    public const LABELS = [7 => 'Documents', 8 => 'Lease Application', 9 => 'Plan'];

    private static function groupName(string $name): ?int
    {
        $name = strtolower(trim($name));
        $name = preg_replace('/^\d+[.)]\s*|\s+folder$/', '', $name);

        return match ($name) {
            'documents', 'document' => 7,
            'lease application', 'lease applications' => 8,
            'plan', 'plans', 'plans & kml' => 9,
            default => null,
        };
    }

    /** Map the three buttons to active Lease folders supplied by CorrectionDocuments. */
    public static function folderIds(array $activeFolders): array
    {
        $ids = [];
        foreach ($activeFolders as $id => $name) {
            $group = self::groupName($name);
            if ($group !== null) {
                $ids[$group] ??= (int) $id;
            }
        }

        return $ids;
    }

    /** Read both current folder IDs and historical rows that stored the UI group. */
    public static function group(?int $folderId): ?int
    {
        if ($folderId === null) {
            return null;
        }
        $attributes = request()->attributes;
        $key = 'lease.checklist.groups';
        if (! $attributes->has($key)) {
            $groups = [];
            $folders = DB::table('folders')->join('modules', 'modules.id', '=', 'folders.module_id')
                ->where('modules.code', 'lease')->pluck('folders.name', 'folders.id');
            foreach ($folders as $id => $name) {
                $groups[$id] = self::groupName($name) ?? $id;
            }
            $attributes->set($key, $groups);
        }

        return $attributes->get($key)[$folderId] ?? $folderId;
    }

    public const FOLDERS = [
        7 => [
            ['id' => 1, 'name' => '1. Land Document', 'default' => 'land_document_title.pdf', 'size' => '1.2 MB', 'mandatory' => true],
            ['id' => 2, 'name' => '2. Consent (If Applicable)', 'default' => 'landowner_consent_deed.pdf', 'size' => '1.1 MB', 'mandatory' => false],
            ['id' => 3, 'name' => '3. Adangal & A-register', 'default' => 'adangal_a_register_record.pdf', 'size' => '2.4 MB', 'mandatory' => true],
            ['id' => 4, 'name' => '4. Patta & Encumbrance Certificate', 'default' => 'patta_chitta_certificate.pdf', 'size' => '890 KB', 'mandatory' => true],
            ['id' => 5, 'name' => '5. Work Order', 'default' => 'work_order_approval.pdf', 'size' => '680 KB', 'mandatory' => false],
            ['id' => 6, 'name' => '6. Gazette', 'default' => 'district_gazette_notification.pdf', 'size' => '1.5 MB', 'mandatory' => false],
            ['id' => 7, 'name' => '7. Recommendation Letter', 'default' => 'ad_mines_recommendation_letter.pdf', 'size' => '820 KB', 'mandatory' => false],
            ['id' => 8, 'name' => '8. Mineral Management System – Application', 'default' => 'mimas_portal_application.pdf', 'size' => '1.9 MB', 'mandatory' => true],
            ['id' => 9, 'name' => '9. Challan downloaded from Mimas', 'default' => 'mimas_treasury_challan.pdf', 'size' => '832 KB', 'mandatory' => false],
            ['id' => 20, 'name' => '10. GST', 'default' => 'gst_certificate.pdf', 'size' => '600 KB', 'mandatory' => false],
            ['id' => 21, 'name' => '11. ID Proof', 'default' => 'id_proof.pdf', 'size' => '500 KB', 'mandatory' => false],
        ],
        8 => [
            ['id' => 10, 'name' => '12. Lease application – signed, FMB, Plan', 'default' => 'signed_lease_application.pdf', 'size' => '2.1 MB', 'mandatory' => true],
            ['id' => 11, 'name' => '13. Affidavit – Income Tax', 'default' => 'affidavit_income_tax.pdf', 'size' => '410 KB', 'mandatory' => true],
            ['id' => 12, 'name' => '14. IT returns (If Applicable)', 'default' => 'it_returns_assessment.pdf', 'size' => '1.3 MB', 'mandatory' => false],
            ['id' => 13, 'name' => '15. Affidavit – Mining Due', 'default' => 'affidavit_mining_dues.pdf', 'size' => '840 KB', 'mandatory' => true],
            ['id' => 14, 'name' => '16. Affidavit – Mining Lease', 'default' => 'affidavit_mining_lease.pdf', 'size' => '380 KB', 'mandatory' => true],
            ['id' => 15, 'name' => '17. Affidavit – 1.5 meter depth', 'default' => 'affidavit_depth_safety.pdf', 'size' => '520 KB', 'mandatory' => false],
            ['id' => 16, 'name' => '18. Affidavit – Hill Areas', 'default' => 'affidavit_hill_areas.pdf', 'size' => '470 KB', 'mandatory' => false],
            ['id' => 22, 'name' => '19. Affidavit – Name Transfer', 'default' => 'affidavit_name_transfer.pdf', 'size' => '400 KB', 'mandatory' => false],
        ],
        9 => [
            ['id' => 17, 'name' => '20. Plan Source File', 'default' => 'plan_source_file.pdf', 'size' => '3.2 MB', 'mandatory' => true],
            ['id' => 18, 'name' => '21. KML File', 'default' => 'quarry_boundary.kml', 'size' => '240 KB', 'mandatory' => true],
            ['id' => 19, 'name' => '22. Plan PDF', 'default' => 'quarry_plan_layout.pdf', 'size' => '4.1 MB', 'mandatory' => true],
        ],
    ];
}
