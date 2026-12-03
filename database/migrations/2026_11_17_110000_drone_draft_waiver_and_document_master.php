<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drone Survey — Lease / Mining / EC / DGPS parity:
 *  - Free fee waiver (payment_status 'free' + waiver columns, payment notes)
 *  - link to the DGPS survey it came from (DGPS -> Drone move)
 *  - checklist columns on drone_documents (master field link, mandatory, custom, file meta)
 *  - the checklist that was hard-coded in the wizard view moves into the document
 *    master (module "drone"); a "Requisition Documents" folder holds the request papers.
 */
return new class extends Migration
{
    private const FIELDS = [
        // folder => [sort for a new folder, [document => required]]
        'Requisition Documents' => [0, [
            'Request Letter' => 1,
            'Lease Area Details & Combined FMB Sketch' => 1,
            'Approved Mining Plan (MP Copy)' => 1,
            'Environmental Clearance (EC) Copy' => 1,
        ]],
        'Flight Logs' => [1, [
            'Drone Mission Flight Log & DGCA RPC Certificate' => 1,
            'Ground Control Points (GCP) Coordinates Sheet' => 1,
        ]],
        'Orthomosaic Maps' => [2, [
            'High-Resolution Orthomosaic Map (GeoTIFF / JPG)' => 1,
        ]],
        'Contour DXF' => [3, [
            'Digital Surface Model (DSM) / Digital Terrain Model (DTM)' => 1,
        ]],
        '3D Mesh' => [4, [
            '3D Dense Point Cloud & Surface Mesh File' => 1,
        ]],
        'Volume Report' => [5, [
            'Volumetric Excavation & Stockpile Calculation Report' => 1,
        ]],
    ];

    public function up(): void
    {
        DB::statement("ALTER TABLE drone_surveys MODIFY payment_status ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");
        Schema::table('drone_surveys', function (Blueprint $t) {
            if (!Schema::hasColumn('drone_surveys', 'dgps_survey_id')) {
                $t->unsignedBigInteger('dgps_survey_id')->nullable()->after('mining_application_id')->index();
            }
            if (!Schema::hasColumn('drone_surveys', 'payment_notes')) {
                $t->text('payment_notes')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('drone_surveys', 'waived_amount')) {
                $t->decimal('waived_amount', 12, 2)->nullable()->after('payment_notes');
                $t->text('waiver_reason')->nullable()->after('waived_amount');
                $t->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
                $t->timestamp('waived_at')->nullable()->after('waived_by');
            }
        });
        Schema::table('drone_documents', function (Blueprint $t) {
            if (!Schema::hasColumn('drone_documents', 'document_field_id')) {
                $t->unsignedBigInteger('document_field_id')->nullable()->after('folder_id')->index();
                $t->boolean('is_mandatory')->default(false)->after('document_name');
                $t->boolean('is_custom')->default(false)->after('is_mandatory');
                $t->string('file_name')->nullable()->after('file_path');
                $t->unsignedBigInteger('uploaded_by')->nullable()->after('status');
            }
        });

        $now = now();
        $moduleId = DB::table('modules')->where('code', 'drone')->value('id');
        if (!$moduleId) return;
        foreach (self::FIELDS as $folderName => [$sort, $docs]) {
            $folderId = DB::table('folders')->where('module_id', $moduleId)->where('name', $folderName)->value('id')
                ?: DB::table('folders')->insertGetId(['module_id' => $moduleId, 'name' => $folderName, 'sort_order' => $sort, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $next = (int) DB::table('document_fields')->where('folder_id', $folderId)->max('sort_order');
            foreach ($docs as $docName => $required) {
                if (!DB::table('document_fields')->where('folder_id', $folderId)->where('name', $docName)->exists()) {
                    DB::table('document_fields')->insert(['folder_id' => $folderId, 'name' => $docName, 'required' => $required, 'sort_order' => ++$next, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'drone')->value('id');
        if ($moduleId) {
            $folderIds = DB::table('folders')->where('module_id', $moduleId)->pluck('id');
            $names = collect(self::FIELDS)->flatMap(fn ($f) => array_keys($f[1]))->all();
            DB::table('document_fields')->whereIn('folder_id', $folderIds)->whereIn('name', $names)->delete();
            DB::table('folders')->where('module_id', $moduleId)->where('name', 'Requisition Documents')->delete();
        }
        Schema::table('drone_documents', function (Blueprint $t) {
            if (Schema::hasColumn('drone_documents', 'document_field_id')) {
                $t->dropColumn(['document_field_id', 'is_mandatory', 'is_custom', 'file_name', 'uploaded_by']);
            }
        });
        Schema::table('drone_surveys', function (Blueprint $t) {
            foreach (['dgps_survey_id', 'payment_notes', 'waived_amount', 'waiver_reason', 'waived_by', 'waived_at'] as $c) {
                if (Schema::hasColumn('drone_surveys', $c)) $t->dropColumn($c);
            }
        });
        DB::statement("UPDATE drone_surveys SET payment_status = 'pending' WHERE payment_status = 'free'");
        DB::statement("ALTER TABLE drone_surveys MODIFY payment_status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
