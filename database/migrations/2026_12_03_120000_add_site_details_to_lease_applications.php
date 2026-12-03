<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lease Step 1: the District Jurisdiction land fields (taluk, village, survey number,
 * patta, land type, extent, lease year) are replaced by one rich-text "Site Details"
 * box, and the lease term is entered as a number of years (lease_period_years,
 * which already exists).
 *
 * Additive only: the old columns on lease_application_land_parcels are kept with
 * their data. Their values are copied once into lease_applications.site_details
 * (only where site_details is still empty), so nothing entered earlier is lost.
 * Same as database/sql/2026_12_03_live_lease_site_details.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('lease_applications', 'site_details')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->longText('site_details')->nullable()->after('village');
            });
        }

        $esc = fn ($v) => htmlspecialchars(trim((string) $v), ENT_QUOTES, 'UTF-8');
        $rows = DB::table('lease_application_land_parcels as p')
            ->leftJoin('districts as d', 'd.id', '=', 'p.district_id')
            ->orderBy('p.lease_application_id')->orderBy('p.sort_order')->orderBy('p.id')
            ->get(['p.lease_application_id', 'd.name as district', 'p.taluk', 'p.village', 'p.survey_number',
                   'p.patta', 'p.land_type', 'p.hectares', 'p.lease_year'])
            ->groupBy('lease_application_id');

        foreach ($rows as $appId => $parcels) {
            $html = '';
            foreach ($parcels as $p) {
                $lines = [];
                foreach (['Taluk' => $p->taluk, 'Village' => $p->village, 'Survey Number' => $p->survey_number,
                          'Patta Number' => $p->patta, 'Land Type' => $p->land_type,
                          'Extent' => $p->hectares !== null && trim((string) $p->hectares) !== '' ? trim($p->hectares) . ' Ha' : null,
                          'Lease Year' => $p->lease_year] as $label => $value) {
                    if ($value !== null && trim((string) $value) !== '') {
                        $lines[] = $label . ': ' . $esc($value);
                    }
                }
                if ($lines) {
                    $html .= '<p><strong>' . $esc($p->district ?: 'District') . '</strong><br>' . implode('<br>', $lines) . '</p>';
                }
            }
            if ($html !== '') {
                DB::table('lease_applications')->where('id', $appId)
                    ->where(fn ($q) => $q->whereNull('site_details')->orWhere('site_details', ''))
                    ->update(['site_details' => $html]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lease_applications', 'site_details')) {
            Schema::table('lease_applications', function (Blueprint $table) {
                $table->dropColumn('site_details');
            });
        }
    }
};
