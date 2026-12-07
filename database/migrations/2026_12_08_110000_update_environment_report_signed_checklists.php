<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EC (B1 ToR / B2) Report and Signed Reports checklists:
 *  - "Checklist for Category B1 / B2 Appraisal" becomes one checklist per category:
 *    "Checklist for Category B1 Appraisal" and "Checklist for Category B2 Appraisal"
 *    (each category sees only its own: EnvironmentProject::EXCLUDED_FIELDS). Existing
 *    slots and uploaded files move to their project's own name.
 *  - Report gets "Draft Checklist" and "Checklist".
 *  - Signed Reports gets every Report document (the approved Report is copied there)
 *    and "Approval Letter".
 *  - environment_projects.report_approved_at / report_approved_by: the Report approval tick.
 */
return new class extends Migration
{
    private const OLD = 'Checklist for Category B1 / B2 Appraisal';
    private const B1 = 'Checklist for Category B1 Appraisal';
    private const B2 = 'Checklist for Category B2 Appraisal';

    /** Report order (names). */
    private const REPORT = [
        'Location Details & Site Description',
        'Covering Letter',
        'Front Page & Title Sheet',
        'Form-1 Application',
        'Pre-Feasibility Report (PFR)',
        'Request for Terms of Reference (ToR)',
        'Executive Summary',
        'Baseline Environmental Study Report',
        'Hydrogeological Report & Water Balance',
        'Statutory Undertaking Affidavit',
        self::B1,
        self::B2,
        'Draft Checklist',
        'Checklist',
        'SEAC Defense PPT Presentation',
    ];

    /** Signed Reports order: the signed bundle, the Report's documents, then the signed-only ones. */
    private const SIGNED = [
        'Upload Signed Reports & Certifications',
        ...self::REPORT,
        'Approval Letter',
        'Work Order',
        'Observation & Preparation Sheet',
        'Preparation Sheet',
        'NABET Certificate',
        'Baseline Studies Report',
        'Mining Plan Approved Letter',
        'Approved Mining Plan',
        '500m Radius Letter',
        'Hydrogeological Report',
        'VAO Letter',
        'KML',
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('environment_projects', 'report_approved_at')) {
            Schema::table('environment_projects', function (Blueprint $table) {
                $table->timestamp('report_approved_at')->nullable();
                $table->unsignedBigInteger('report_approved_by')->nullable();
            });
        }

        $moduleId = DB::table('modules')->where('code', 'environment')->value('id') ?: 1;
        $now = now();

        DB::transaction(function () use ($moduleId, $now) {
            foreach (['Report' => self::REPORT, 'Signed Reports' => self::SIGNED] as $folderName => $order) {
                $folderId = DB::table('folders')->where('module_id', $moduleId)->where('name', $folderName)->value('id');
                if (!$folderId) {
                    continue;
                }

                // 1. The shared checklist becomes the B2 one; B1 gets its own field
                $old = DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::OLD)->first();
                if ($old && !DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::B2)->exists()) {
                    DB::table('document_fields')->where('id', $old->id)->update(['name' => self::B2, 'updated_at' => $now]);
                }
                $b2Field = DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::B2)->first();

                // 2. Missing fields (optional, so no project is blocked by them)
                foreach ($order as $name) {
                    if (!DB::table('document_fields')->where('folder_id', $folderId)->where('name', $name)->exists()) {
                        DB::table('document_fields')->insert([
                            'folder_id'  => $folderId,
                            'name'       => $name,
                            // the B1 checklist is as required as the B2 one it was split from
                            'required'   => $name === self::B1 && $b2Field ? $b2Field->required : false,
                            'sort_order' => 0,
                            'status'     => 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                // 3. Sort order as listed; anything else keeps its place after them
                $sort = 0;
                foreach ($order as $name) {
                    DB::table('document_fields')->where('folder_id', $folderId)->where('name', $name)
                        ->update(['sort_order' => ++$sort, 'updated_at' => $now]);
                }
                DB::table('document_fields')->where('folder_id', $folderId)->whereNotIn('name', $order)->orderBy('sort_order')->orderBy('id')
                    ->get(['id'])->each(function ($f) use (&$sort, $now) {
                        DB::table('document_fields')->where('id', $f->id)->update(['sort_order' => ++$sort, 'updated_at' => $now]);
                    });

                // 4. Project slots of the old checklist: B1 projects move to the B1 field, the rest are renamed B2
                if ($b2Field) {
                    $b1FieldId = DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::B1)->value('id');
                    $b1Projects = DB::table('environment_projects')->where('category', 'B1')->pluck('id');
                    DB::table('environment_documents')->where('folder_id', $folderId)->where('document_field_id', $b2Field->id)
                        ->whereIn('environment_project_id', $b1Projects)
                        ->update(['document_field_id' => $b1FieldId, 'document_name' => self::B1, 'updated_at' => $now]);
                    DB::table('environment_documents')->where('folder_id', $folderId)->where('document_field_id', $b2Field->id)
                        ->where('document_name', self::OLD)
                        ->update(['document_name' => self::B2, 'updated_at' => $now]);
                }
            }
        });
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'environment')->value('id') ?: 1;
        $now = now();
        DB::transaction(function () use ($moduleId, $now) {
            foreach (['Report', 'Signed Reports'] as $folderName) {
                $folderId = DB::table('folders')->where('module_id', $moduleId)->where('name', $folderName)->value('id');
                if (!$folderId) continue;
                $b2Id = DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::B2)->value('id');
                $b1Id = DB::table('document_fields')->where('folder_id', $folderId)->where('name', self::B1)->value('id');
                if ($b2Id) {
                    DB::table('document_fields')->where('id', $b2Id)->update(['name' => self::OLD, 'updated_at' => $now]);
                    DB::table('environment_documents')->where('folder_id', $folderId)
                        ->whereIn('document_name', [self::B1, self::B2])
                        ->update(['document_field_id' => $b2Id, 'document_name' => self::OLD, 'updated_at' => $now]);
                }
                if ($b1Id) {
                    DB::table('document_fields')->where('id', $b1Id)->delete();
                }
            }
        });

        if (Schema::hasColumn('environment_projects', 'report_approved_at')) {
            Schema::table('environment_projects', function (Blueprint $table) {
                $table->dropColumn(['report_approved_at', 'report_approved_by']);
            });
        }
    }
};
