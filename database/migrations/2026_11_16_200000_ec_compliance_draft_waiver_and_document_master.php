<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EC Half-Yearly Compliance — Lease / Mining / EC parity:
 *  - Free fee waiver (payment_status 'free' + waiver columns)
 *  - document rows linked to the master document field they came from
 *  - the statutory checklist moves out of the Blade view into the document
 *    master (module "ec_compliance", one folder per wizard step) so it can be
 *    managed like every other module.
 */
return new class extends Migration
{
    private const FOLDERS = [
        // folder name => [sort, [document name => required]]
        'Documents' => [1, [
            '500m Letter / Certificate' => 1,
            '300m Letter / Certificate' => 1,
            'Consent to Operate (CTO) — TNPCB' => 1,
            'Registered Lease Deed Agreement' => 1,
            'Explosive License & Magazine Certificate' => 1,
            'Quarry Workers Insurance Policy' => 1,
            'Newspaper Advertisement (English & Tamil)' => 1,
            'Quarry Name Board Photo' => 1,
            'Greenbelt Plantation & Fencing Photos' => 1,
            'Labour Rest Shed & Toilet Photos' => 1,
            'First Aid Box Facility Photo' => 1,
            'RO Drinking Water Facility Photo' => 1,
            'Haul Road Water Sprinkling Photo' => 1,
            'Safety Equipment (PPE) Photo' => 1,
            'CSR Activity Photos' => 0,
            'CER Activity Photos' => 0,
            'Last Mineral Transit Permit / Dispatch Details' => 1,
            'Tarpaulin Covered Transport Trucks Photo' => 1,
            'CCTV Camera Installation Photo' => 1,
        ]],
        'Site Analysis (NABL)' => [2, [
            'Air Quality Monitoring Report' => 1,
            'Noise Level Monitoring Report' => 1,
            'Soil Sample Analysis Report' => 1,
            'Water Sample Test Report' => 1,
        ]],
        'Report Preparation' => [3, [
            'Front Page / Cover Sheet' => 1,
            'Covering Letter to MoEFCC / SEIAA' => 1,
            'EC Compliance Report' => 1,
        ]],
        'Parivesh Upload' => [4, [
            'Parivesh Acknowledgement Receipt' => 1,
        ]],
    ];

    public function up(): void
    {
        DB::statement("ALTER TABLE ec_compliances MODIFY payment_status ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");
        Schema::table('ec_compliances', function (Blueprint $t) {
            if (!Schema::hasColumn('ec_compliances', 'waived_amount')) {
                $t->decimal('waived_amount', 12, 2)->nullable()->after('payment_notes');
                $t->text('waiver_reason')->nullable()->after('waived_amount');
                $t->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
                $t->timestamp('waived_at')->nullable()->after('waived_by');
            }
        });
        Schema::table('ec_compliance_documents', function (Blueprint $t) {
            if (!Schema::hasColumn('ec_compliance_documents', 'document_field_id')) {
                $t->unsignedBigInteger('document_field_id')->nullable()->after('folder_category')->index();
            }
        });

        $now = now();
        $moduleId = DB::table('modules')->where('code', 'ec_compliance')->value('id')
            ?: DB::table('modules')->insertGetId(['code' => 'ec_compliance', 'name' => 'EC Compliance', 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);

        foreach (self::FOLDERS as $folderName => [$sort, $docs]) {
            $folderId = DB::table('folders')->where('module_id', $moduleId)->where('name', $folderName)->value('id')
                ?: DB::table('folders')->insertGetId(['module_id' => $moduleId, 'name' => $folderName, 'sort_order' => $sort, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $i = 1;
            foreach ($docs as $docName => $required) {
                if (!DB::table('document_fields')->where('folder_id', $folderId)->where('name', $docName)->exists()) {
                    DB::table('document_fields')->insert(['folder_id' => $folderId, 'name' => $docName, 'required' => $required, 'sort_order' => $i, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
                }
                $i++;
            }
        }
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ec_compliance')->value('id');
        if ($moduleId) {
            $folderIds = DB::table('folders')->where('module_id', $moduleId)->pluck('id');
            DB::table('document_fields')->whereIn('folder_id', $folderIds)->delete();
            DB::table('folders')->whereIn('id', $folderIds)->delete();
            DB::table('modules')->where('id', $moduleId)->delete();
        }
        Schema::table('ec_compliance_documents', function (Blueprint $t) {
            if (Schema::hasColumn('ec_compliance_documents', 'document_field_id')) $t->dropColumn('document_field_id');
        });
        Schema::table('ec_compliances', function (Blueprint $t) {
            if (Schema::hasColumn('ec_compliances', 'waived_amount')) $t->dropColumn(['waived_amount', 'waiver_reason', 'waived_by', 'waived_at']);
        });
        DB::statement("UPDATE ec_compliances SET payment_status = 'pending' WHERE payment_status = 'free'");
        DB::statement("ALTER TABLE ec_compliances MODIFY payment_status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
