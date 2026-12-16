<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Step 7 (Invoice Documents: A. EIA Invoice & B. AEA Invoice) folders
     * alongside Step 6's 50-folder Organizational Repository, and shift
     * existing applications at step >= 7 to match the new 10-step numbering.
     */
    public function up(): void
    {
        if (Schema::hasTable('nabet_repository_folders')) {
            if (!Schema::hasColumn('nabet_repository_folders', 'group_key')) {
                Schema::table('nabet_repository_folders', function (Blueprint $table) {
                    $table->string('group_key', 32)->default('repository')->after('id');
                });

                DB::table('nabet_repository_folders')->update(['group_key' => 'repository']);

                $hasOldUnique = collect(DB::select("SHOW INDEX FROM nabet_repository_folders WHERE Key_name = 'nabet_repository_folders_serial_no_unique'"))->isNotEmpty();
                Schema::table('nabet_repository_folders', function (Blueprint $table) use ($hasOldUnique) {
                    if ($hasOldUnique) {
                        $table->dropUnique('nabet_repository_folders_serial_no_unique');
                    }
                    $table->unique(['group_key', 'serial_no'], 'nabet_repo_group_serial_uq');
                    $table->index(['group_key', 'sort_order'], 'nabet_repo_group_sort_idx');
                });
            }

            $now = now();
            $invoiceFolders = [
                // A. EIA Invoice (4 folders)
                [1, 'A', 'A. EIA Invoice', '#1d4ed8', 'EIA-INV-01', 'Application Fees'],
                [2, 'A', 'A. EIA Invoice', '#1d4ed8', 'EIA-INV-02', 'Desktop Assessment Fee'],
                [3, 'A', 'A. EIA Invoice', '#1d4ed8', 'EIA-INV-03', 'Office Assessment Fee'],
                [4, 'A', 'A. EIA Invoice', '#1d4ed8', 'EIA-INV-04', 'Other'],

                // B. AEA Invoice (4 folders)
                [5, 'B', 'B. AEA Invoice', '#059669', 'AEA-INV-01', 'Application Fees'],
                [6, 'B', 'B. AEA Invoice', '#059669', 'AEA-INV-02', 'Desktop Assessment Fee'],
                [7, 'B', 'B. AEA Invoice', '#059669', 'AEA-INV-03', 'Office Assessment Fee'],
                [8, 'B', 'B. AEA Invoice', '#059669', 'AEA-INV-04', 'Other'],
            ];

            foreach ($invoiceFolders as [$serial, $catCode, $catName, $color, $code, $name]) {
                DB::table('nabet_repository_folders')->updateOrInsert(
                    ['group_key' => 'invoice_doc', 'serial_no' => $serial],
                    [
                        'category_code'  => $catCode,
                        'category_name'  => $catName,
                        'category_color' => $color,
                        'folder_code'    => $code,
                        'folder_name'    => $name,
                        'sort_order'     => $serial,
                        'is_active'      => true,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]
                );
            }
        }

        if (Schema::hasTable('nabet_applications')) {
            DB::table('nabet_applications')
                ->where('current_step', '>=', 7)
                ->increment('current_step');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nabet_applications')) {
            DB::table('nabet_applications')
                ->where('current_step', '>=', 8)
                ->decrement('current_step');
        }

        if (Schema::hasTable('nabet_repository_folders') && Schema::hasColumn('nabet_repository_folders', 'group_key')) {
            DB::table('nabet_repository_folders')->where('group_key', 'invoice_doc')->delete();

            Schema::table('nabet_repository_folders', function (Blueprint $table) {
                $table->dropIndex('nabet_repo_group_sort_idx');
                $table->dropUnique('nabet_repo_group_serial_uq');
                $table->unique('serial_no', 'nabet_repository_folders_serial_no_unique');
                $table->dropColumn('group_key');
            });
        }
    }
};
