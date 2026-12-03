<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PPT documents: EDS & EDS Reply, Demand Note & Challan and File Number Details come
 * before PPT, Radius KML, Salient Features and Drone Video / Photos; Environmental Clearance stays last.
 * Only the display order changes (no document is touched).
 */
return new class extends Migration
{
    private array $order = [
        'Documents', 'EDS & EDS Reply', 'Demand Note & Challan', 'File Number Details',
        'PPT', 'Radius KML', 'Salient Features', 'Drone Video / Photos',
        'SEAC Agenda', 'SEAC Minutes', 'ADS & ADS Reply', 'CER Affidavit',
        'SEIAA Agenda', 'SEIAA Minutes', 'SEIAA ADS & Reply', 'Environmental Clearance',
    ];

    public function up(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }
        foreach ($this->order as $i => $name) {
            DB::table('folders')->where('module_id', $moduleId)->where('name', $name)->update(['sort_order' => $i + 1]);
        }
    }

    public function down(): void
    {
        $moduleId = DB::table('modules')->where('code', 'ppt')->value('id');
        if (!$moduleId) {
            return;
        }
        $old = ['Documents', 'PPT', 'Radius KML', 'Salient Features', 'Drone Video / Photos', 'EDS & EDS Reply', 'Demand Note & Challan', 'File Number Details',
                'SEAC Agenda', 'SEAC Minutes', 'ADS & ADS Reply', 'CER Affidavit', 'SEIAA Agenda', 'SEIAA Minutes', 'SEIAA ADS & Reply', 'Environmental Clearance'];
        foreach ($old as $i => $name) {
            DB::table('folders')->where('module_id', $moduleId)->where('name', $name)->update(['sort_order' => $i + 1]);
        }
    }
};
