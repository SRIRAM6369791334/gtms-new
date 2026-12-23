<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ApplicationPurge
{
    private const OWNED = [
        'lease' => ['lease_application_id', 'lease_documents', 'lease_application_land_parcels', 'lease_application_minerals', 'lease_survey_numbers', 'mimas_credentials'],
        'mining' => ['mining_application_id', 'mining_documents', 'mining_application_minerals', 'mining_boundary_points', 'mining_production_schedules'],
        'environment' => ['environment_project_id', 'environment_documents'],
        'ppt' => ['ppt_application_id', 'ppt_documents', 'ppt_application_land_parcels', 'ppt_agendas'],
        'ec_certificate' => ['ec_certificate_id', 'ec_certificate_documents'],
        'ec_compliance' => ['ec_compliance_id', 'ec_compliance_documents'],
        'dgps' => ['dgps_survey_id', 'dgps_documents', 'dgps_points'],
        'drone' => ['drone_survey_id', 'drone_documents', 'drone_survey_extractions', 'drone_survey_flights'],
        'nabet' => ['nabet_application_id', 'nabet_documents', 'nabet_activity_logs', 'nabet_assessment_records', 'nabet_nc_records', 'nabet_employees', 'nabet_payment_records', 'nabet_invoices'],
    ];

    private const FILES = [
        'application_document_originals' => 'file_path', 'ppt_agendas' => 'agenda_pdf,mom_pdf',
        'lease_documents' => 'file_path', 'mining_documents' => 'file_path', 'environment_documents' => 'file_path',
        'ec_certificate_documents' => 'file_path', 'ec_compliance_documents' => 'file_path', 'ppt_documents' => 'file_path',
        'dgps_documents' => 'file_path', 'drone_documents' => 'file_path', 'nabet_documents' => 'file_path',
        'nabet_invoice_documents' => 'file_path', 'nabet_invoices' => 'seal_image_path', 'lease_applications' => 'go_file',
        'environment_projects' => 'public_hearing_minutes_file', 'ec_certificates' => 'certificate_file',
        'ec_compliances' => 'ec_certificate_file', 'mining_applications' => 'approval_file,kml_file_path',
        'dgps_surveys' => 'gtm_report_file,autocad_dwg_file', 'drone_surveys' => 'deliverable_files_path,gtms_report_file',
        'environmental_documents' => 'file_path',
    ];

    public function inspect(array $rows, array &$blocks): array
    {
        $storage = app(PurgeStorage::class);
        $records = $roots = $files = [];
        $collect = function ($table, $query) use (&$records) {
            $ids = $query->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if ($ids) {
                $records[$table] = array_merge($records[$table] ?? [], $ids);
            }
        };
        foreach ($rows as $row) {
            $type = $row['module'];
            $id = $row['record_id'];
            $class = ApplicationTrash::TYPES[$type][0];
            $roots[(new $class)->getTable()][] = $id;
            $collect('application_document_originals', DB::table('application_document_originals')->where('module',$type)->where('application_id',$id));
            $tables = self::OWNED[$type];
            $field = array_shift($tables);
            foreach ($tables as $table) {
                $collect($table, DB::table($table)->where($field, $id));
            }
            if ($type === 'lease') {
                if (DB::table('mineral_stockpiles')->where($field, $id)->lockForUpdate()->first()) {
                    $blocks[] = "Lease #$id is used by a mineral stockpile.";
                }
                $collect('quotations', DB::table('quotations')->where($field, $id));
            }
            $aliases = $type === 'ec_certificate' ? ['ec', 'ec_certificate'] : [$type];
            foreach (['application_handlers', 'application_payments', 'application_gst', 'payment_receipts'] as $table) {
                $collect($table, DB::table($table)->whereIn('application_type', $aliases)->where('application_id', $id));
            }
            $collect('project_flows', DB::table('project_flows')->where('flowable_type', $class)->where('flowable_id', $id));
        }
        // Customer Tracking invoices have no receipt_id. A customer or Common ID alone
        // cannot establish ownership, so only use the exact keys saved when issued.
        $prefixes = ['environment' => 'env', 'ec_certificate' => 'cert', 'ec_compliance' => 'comp'];
        $keys = array_map(fn ($row) => ($prefixes[$row['module']] ?? $row['module']).'_'.$row['record_id'], $rows);
        $tracking = DB::table('issued_invoices')->where('source', 'tracking')->whereNotNull('snapshot')
            ->orderBy('id')->lockForUpdate()->get(['id', 'snapshot']);
        foreach ($tracking as $invoice) {
            $linked = json_decode($invoice->snapshot, true)['application_keys'] ?? [];
            if (! is_array($linked) || ! array_intersect($linked, $keys)) {
                continue;
            }
            if (array_diff($linked, $keys)) {
                $blocks[] = "Tracking invoice #$invoice->id is shared with another application.";
            } else {
                $records['issued_invoices'][] = $invoice->id;
            }
        }

        $receipts = $records['payment_receipts'] ?? [];
        if ($receipts) {
            $collect('issued_invoices', DB::table('issued_invoices')->whereIn('receipt_id', $receipts));
            $combined = [];
            foreach (DB::table('issued_invoices')->where('source', 'combined')->select('id', 'snapshot')->lockForUpdate()->get() as $invoice) {
                $ids = json_decode($invoice->snapshot, true)['receipt_ids'] ?? [];
                if (array_intersect($ids, $receipts)) {
                    $combined[] = '#'.$invoice->id;
                }
            }
            if ($combined) {
                $blocks[] = 'Shared invoices block permanent deletion. Review the linked receipts for combined invoices '.implode(', ', $combined).'.';
            }
        }
        if ($quotes = $records['quotations'] ?? []) {
            if (DB::table('payment_receipts')->whereIn('quotation_id', $quotes)->whereNotIn('id', $receipts)->lockForUpdate()->first()) {
                $blocks[] = 'Quotation shared with another receipt.';
            }
            $collect('quotation_items', DB::table('quotation_items')->whereIn('quotation_id', $quotes));
        }
        if ($invoices = $records['nabet_invoices'] ?? []) {
            if (DB::table('nabet_payment_records')->whereIn('nabet_invoice_id', $invoices)->whereNotIn('id', $records['nabet_payment_records'] ?? [])->lockForUpdate()->first()) {
                $blocks[] = 'NABET invoice shared with another payment.';
            }
            foreach (['nabet_invoice_items', 'nabet_invoice_documents'] as $table) {
                $collect($table, DB::table($table)->whereIn('nabet_invoice_id', $invoices));
            }
        }
        $owned = $roots + $records;
        foreach (self::FILES as $table => $fields) {
            if (empty($owned[$table])) {
                continue;
            }
            foreach (explode(',', $fields) as $field) {
                foreach (DB::table($table)->whereIn('id', $owned[$table])->pluck($field) as $path) {
                    if (! $path) {
                        continue;
                    }
                    if (! is_string($path)) {
                        $blocks[] = 'Unverified file reference.';

                        continue;
                    }
                    try {
                        $files[$path] = $storage->identity($path);
                    } catch (\RuntimeException $e) {
                        $blocks[] = "Unverified file location in $table.";
                    }
                }
            }
        }
        if ($files && $this->sharedPaths(array_keys($files), $owned)) {
            $blocks[] = 'A file is shared with another record.';
        }
        ksort($files);

        return ['records' => $records, 'files' => $files];
    }

    // One query per file field for the entire batch, not per document.
    public function sharedPaths(array $paths, array $owned = []): array
    {
        $shared = [];
        if (! $paths) {
            return [];
        }
        foreach (self::FILES as $table => $fields) {
            foreach (explode(',', $fields) as $field) {
                $query = DB::table($table)->whereIn($field, $paths)->whereNotIn('id', $owned[$table] ?? []);
                if ($owned) {
                    $query->lockForUpdate();
                }
                foreach ($query->pluck($field) as $path) {
                    $shared[$path] = true;
                }
            }
        }

        return $shared;
    }

    public function remove(array $impact): void
    {
        $records = $impact['records'];
        foreach (['issued_invoices', 'payment_receipts', 'quotation_items', 'nabet_invoice_items', 'nabet_invoice_documents', 'nabet_documents', 'nabet_payment_records'] as $table) {
            if (isset($records[$table])) {
                DB::table($table)->whereIn('id', $records[$table])->delete();
            }
            unset($records[$table]);
        }
        foreach ($records as $table => $ids) {
            DB::table($table)->whereIn('id', $ids)->delete();
        }
    }
}
