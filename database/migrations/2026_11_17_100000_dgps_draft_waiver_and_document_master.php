<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DGPS Survey — Lease / Mining / EC parity:
 *  - Free fee waiver (payment_status 'free' + waiver columns)
 *  - checklist columns on dgps_documents (master field link, mandatory, custom, file meta)
 *  - the statutory checklist that was hard-coded in the wizard view moves into the
 *    document master, under the existing DGPS folders (module "dgps").
 */
return new class extends Migration
{
    private const FIELDS = [
        // folder => [document => required]
        'Raw GPS Data' => [
            'Raw RINEX Base & Rover Observation Data' => 1,
        ],
        'Field Data' => [
            'Benchmark Fixation & Control Network Sheet' => 1,
            'DGPS Field Traverse & Calibration Log' => 0,
        ],
        'GTM Report' => [
            'Boundary Pillar Coordinates (Lat/Long & UTM)' => 1,
        ],
        'AutoCAD Maps' => [
            'Cadastral Survey / FMB Map Superimposition' => 1,
            'Boundary Polygon KML / KMZ File' => 1,
        ],
    ];

    public function up(): void
    {
        DB::statement("ALTER TABLE dgps_surveys MODIFY payment_status ENUM('pending','partial','paid','free') NOT NULL DEFAULT 'pending'");
        Schema::table('dgps_surveys', function (Blueprint $t) {
            if (!Schema::hasColumn('dgps_surveys', 'waived_amount')) {
                $t->decimal('waived_amount', 12, 2)->nullable()->after('payment_status');
                $t->text('waiver_reason')->nullable()->after('waived_amount');
                $t->unsignedBigInteger('waived_by')->nullable()->after('waiver_reason');
                $t->timestamp('waived_at')->nullable()->after('waived_by');
            }
            if (!Schema::hasColumn('dgps_surveys', 'payment_notes')) {
                $t->text('payment_notes')->nullable()->after('payment_status');
            }
        });
        Schema::table('dgps_documents', function (Blueprint $t) {
            if (!Schema::hasColumn('dgps_documents', 'document_field_id')) {
                $t->unsignedBigInteger('document_field_id')->nullable()->after('folder_id')->index();
                $t->boolean('is_mandatory')->default(false)->after('document_name');
                $t->boolean('is_custom')->default(false)->after('is_mandatory');
                $t->string('file_name')->nullable()->after('file_path');
                $t->unsignedBigInteger('file_size')->nullable()->after('file_name');
                $t->unsignedBigInteger('uploaded_by')->nullable()->after('status');
            }
        });

        $now = now();
        $moduleId = DB::table('modules')->where('code', 'dgps')->value('id');
        if (!$moduleId) return;
        foreach (self::FIELDS as $folderName => $docs) {
            $folderId = DB::table('folders')->where('module_id', $moduleId)->where('name', $folderName)->value('id');
            if (!$folderId) continue;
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
        $moduleId = DB::table('modules')->where('code', 'dgps')->value('id');
        if ($moduleId) {
            $folderIds = DB::table('folders')->where('module_id', $moduleId)->pluck('id');
            $names = collect(self::FIELDS)->flatMap(fn ($d) => array_keys($d))->all();
            DB::table('document_fields')->whereIn('folder_id', $folderIds)->whereIn('name', $names)->delete();
        }
        Schema::table('dgps_documents', function (Blueprint $t) {
            if (Schema::hasColumn('dgps_documents', 'document_field_id')) {
                $t->dropColumn(['document_field_id', 'is_mandatory', 'is_custom', 'file_name', 'file_size', 'uploaded_by']);
            }
        });
        Schema::table('dgps_surveys', function (Blueprint $t) {
            if (Schema::hasColumn('dgps_surveys', 'waived_amount')) $t->dropColumn(['waived_amount', 'waiver_reason', 'waived_by', 'waived_at']);
            if (Schema::hasColumn('dgps_surveys', 'payment_notes')) $t->dropColumn('payment_notes');
        });
        DB::statement("UPDATE dgps_surveys SET payment_status = 'pending' WHERE payment_status = 'free'");
        DB::statement("ALTER TABLE dgps_surveys MODIFY payment_status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
