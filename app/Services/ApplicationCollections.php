<?php

namespace App\Services;

use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EcCompliance;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\PaymentReceipt;
use App\Models\PptApplication;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Money recorded on the module applications themselves.
 *
 * An application's paid_amount holds everything paid on it: amounts typed in
 * the module's Payment step AND amounts collected through Accounts (Collect
 * Payment adds to it). Receipts exist only for the second kind, so
 *     paid in the application (no receipt) = paid_amount - receipts for it.
 * Ledger and reports count that part as "Recorded in application".
 */
class ApplicationCollections
{
    public const DIRECT_MODE = 'Recorded in application';

    /** type => [model, module label, reference column, draft test] */
    public static function modules(): array
    {
        return [
            'lease'         => [LeaseApplication::class, 'Lease Application', 'application_no', fn ($r) => $r->status === 'draft'],
            'mining'        => [MiningApplication::class, 'Mining Plan', 'application_no', fn ($r) => $r->status === 'draft'],
            // EC: status 'draft' is Stage 6.1 of a submitted project; only the ENV-DRAFT code means the wizard is unfinished
            'environment'   => [EnvironmentProject::class, 'Environmental Clearance', 'project_code', fn ($r) => $r->is_intake_draft],
            'ppt'           => [PptApplication::class, 'PPT Department', 'application_no', fn ($r) => $r->status === 'draft'],
            'ec'            => [EcCertificate::class, 'EC Certificate', 'ec_ref_no', fn ($r) => $r->status === 'draft'],
            'ec_compliance' => [EcCompliance::class, 'EC Compliance', 'compliance_no', fn ($r) => $r->status === 'draft'],
            'dgps'          => [DgpsSurvey::class, 'DGPS Survey', 'survey_no', fn ($r) => $r->survey_status === 'draft'],
            'drone'         => [DroneSurvey::class, 'Drone Survey', 'survey_no', fn ($r) => $r->survey_status === 'draft'],
        ];
    }

    /** Receipt application_type -> module type used here. */
    public static function normalizeType(?string $type): ?string
    {
        $t = strtolower(trim((string) $type));
        return match ($t) {
            '' => null,
            'ec_certificate', 'ec-certificate' => 'ec',
            'environment_project', 'eviron' => 'environment',
            default => $t,
        };
    }

    /**
     * Submitted (non-draft) applications with their money columns.
     * Options: customer_id, type.
     */
    public function applications(array $opt = []): Collection
    {
        $rows = collect();
        // GST on top of the fee: each application's own rates, else the default SGST + CGST
        $gstRates = \App\Support\ApplicationGst::storedRates();
        $gstPaid = \App\Support\ApplicationGst::paidMap(!empty($opt['customer_id']) ? (int) $opt['customer_id'] : null);
        foreach (self::modules() as $type => [$cls, $label, $refCol, $isDraft]) {
            if (!empty($opt['type']) && self::normalizeType($opt['type']) !== $type) {
                continue;
            }
            $q = $cls::query()->with('customer:id,customer_name,company_name,district_id');
            if (!empty($opt['customer_id'])) {
                $q->where('customer_id', $opt['customer_id']);
            }
            foreach ($q->get() as $r) {
                if ($isDraft($r)) {
                    continue;
                }
                $free = $r->payment_status === 'free';
                $value = $free ? 0.0 : (float) $r->product_value;
                $paid = $free ? 0.0 : (float) $r->paid_amount;
                $gKey = $type . '_' . $r->id;
                $rates = $free ? ['sgst' => 0.0, 'cgst' => 0.0] : ($gstRates[$gKey] ?? \App\Support\ApplicationGst::defaults());
                $gst = \App\Support\ApplicationGst::split($value, $rates);
                $gPaid = (float) ($gstPaid[$gKey] ?? 0);
                $feePending = $free ? 0.0 : max(0.0, round($value - $paid, 2));
                $gstPending = max(0.0, round($gst['gst'] - $gPaid, 2));
                $rows->push((object) [
                    'type'          => $type,
                    'module'        => $label,
                    'id'            => $r->id,
                    'ref'           => $r->{$refCol} ?: strtoupper($type) . '-' . $r->id,
                    'customer_id'   => $r->customer_id,
                    'customer'      => $r->customer,
                    'district_id'   => $r->district_id ?? $r->customer?->district_id,
                    'created_by'    => $r->created_by,
                    'value'         => $value,
                    'paid'          => $paid,
                    'pending'       => $feePending, // the fee still due (GST apart)
                    'sgst_rate'     => $rates['sgst'],
                    'cgst_rate'     => $rates['cgst'],
                    'sgst'          => $gst['sgst'],
                    'cgst'          => $gst['cgst'],
                    'gst'           => $gst['gst'],
                    'total'         => round($value + $gst['gst'], 2), // fee + GST
                    'gst_paid'      => $gPaid,
                    'gst_pending'   => $gstPending,
                    'total_pending' => round($feePending + $gstPending, 2),
                    'payment_status'=> $r->payment_status,
                    'is_free'       => $free,
                    'waived_amount' => (float) ($r->waived_amount ?? 0),
                    'waiver_reason' => $r->waiver_reason,
                    'updated_at'    => $r->updated_at ?? $r->created_at,
                    'created_at'    => $r->created_at ?? $r->updated_at,
                ]);
            }
        }
        return $rows;
    }

    /** "type_id" => total of receipts collected for that application. */
    public function receiptTotals(array $opt = []): Collection
    {
        $q = PaymentReceipt::query()->whereNotNull('application_type')->whereNotNull('application_id');
        if (!empty($opt['customer_id'])) {
            $q->where('customer_id', $opt['customer_id']);
        }
        // the fee part only: GST received on Record Payment is not part of the application's paid amount
        return $q->get(['application_type', 'application_id', 'amount_paid', 'gst_amount'])
            ->groupBy(fn ($r) => self::normalizeType($r->application_type) . '_' . $r->application_id)
            ->map(fn ($g) => (float) $g->sum(fn ($r) => (float) $r->amount_paid - (float) $r->gst_amount));
    }

    /**
     * Applications with money paid in the application itself (not by receipt),
     * each with ->direct_paid and ->direct_date.
     */
    public function directPayments(array $opt = []): Collection
    {
        return $this->directPaymentsAll($opt)->filter(fn ($a) => $a->direct_paid > 0.004)->values();
    }

    /** All submitted applications, each with ->receipt_paid, ->direct_paid and ->direct_date. */
    public function directPaymentsAll(array $opt = []): Collection
    {
        $receipts = $this->receiptTotals($opt);
        return $this->applications($opt)->map(function ($a) use ($receipts) {
            $a->receipt_paid = (float) ($receipts[$a->type . '_' . $a->id] ?? 0);
            $a->direct_paid = round(max(0.0, $a->paid - $a->receipt_paid), 2);
            $a->direct_date = $a->updated_at ? Carbon::parse($a->updated_at) : null;
            return $a;
        });
    }
}
