<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\ApplicationPayment;
use App\Models\Customer;
use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EcCompliance;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\PaymentReceipt;
use App\Models\PptApplication;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentCollectionController extends Controller implements HasMiddleware
{
    /**
     * Define route middleware for permission gating.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:account.create', only: ['create', 'store']),
            new Middleware('permission:account.view', only: ['getCustomerPendingDues']),
        ];
    }

    /**
     * Display the payment collection desk interface.
     */
    public function create(Request $request): View
    {
        $customers = Customer::orderBy('customer_name')
            ->get(['id', 'customer_name', 'company_name', 'mobile_num', 'gstin', 'slug']);

        $selectedCustomerId = $request->query('customer_id');
        $selectedAppType    = $request->query('application_type');
        $selectedAppId      = $request->query('application_id');

        // Recent receipts for the quick-view panel (last 6)
        $recentReceipts = PaymentReceipt::with('customer')
            ->latest()
            ->take(6)
            ->get(['id', 'receipt_number', 'customer_id', 'amount_paid', 'payment_mode', 'transaction_date', 'created_at']);

        $bankAccounts = BankAccount::where('is_active', true)->orderByDesc('is_default')->get();

        return view('pages.accounts.payments.create', compact(
            'customers',
            'selectedCustomerId',
            'selectedAppType',
            'selectedAppId',
            'recentReceipts',
            'bankAccounts'
        ));
    }

    /**
     * AJAX endpoint: Query all outstanding dues across all 7 statutory modules + EC Compliance.
     */
    public function getCustomerPendingDues($customer): JsonResponse
    {
        if (!($customer instanceof Customer)) {
            $customer = Customer::where('id', $customer)
                ->orWhere('slug', $customer)
                ->firstOrFail();
        }

        $dues = [];
        $totalProductValue = 0.0;
        $totalPaid = 0.0;
        $totalPending = 0.0;
        $pendingCount = 0;

        // Preload all historical payment receipts for this customer to map installments
        $allCustomerReceipts = PaymentReceipt::where('customer_id', $customer->id)
            ->with(['creator'])
            ->orderBy('id', 'asc')
            ->get();

        $getHistory = function(string $type, int $id) use ($allCustomerReceipts) {
            $normTarget = ($type === 'ec') ? 'ec_certificate' : $type;
            $filtered = $allCustomerReceipts->filter(function ($r) use ($normTarget, $id) {
                $rType = strtolower(trim($r->application_type ?? ''));
                if ($rType === 'ec') $rType = 'ec_certificate';
                return $rType === $normTarget && (int)$r->application_id === (int)$id;
            })->values();

            $total = $filtered->count();
            return $filtered->map(function ($r, $index) use ($total) {
                return [
                    'id'               => $r->id,
                    'installment_no'   => $index + 1,
                    'installment_label'=> 'Installment #' . ($index + 1) . ($total > 0 ? ' of ' . $total : ''),
                    'receipt_number'   => $r->receipt_number,
                    'amount_paid'      => (float) $r->amount_paid,
                    'gst_amount'       => (float) ($r->gst_amount ?? 0),
                    'previous_paid'    => (float) ($r->previous_paid ?? 0),
                    'balance_due'      => (float) ($r->balance_due ?? 0),
                    'payment_mode'     => $r->payment_mode,
                    'bank_name'        => $r->bank_name,
                    'reference_number' => $r->reference_number,
                    'transaction_date' => $r->transaction_date ? $r->transaction_date->format('Y-m-d') : ($r->created_at ? $r->created_at->format('Y-m-d') : ''),
                    'formatted_date'   => $r->transaction_date ? $r->transaction_date->format('d M Y') : ($r->created_at ? $r->created_at->format('d M Y') : ''),
                    'notes'            => $r->notes,
                    'creator_name'     => $r->creator?->name ?? 'Accounts Officer',
                    'view_url'         => route('accounts.receipts.show', $r->id),
                    'print_url'        => route('accounts.receipts.print', $r->id),
                ];
            })->toArray();
        };

        $buildReceiptMetrics = function (array $history, float $paid, float $pending, string $status): array {
            // the fee part of the receipts (GST collected on Record Payment is not part of the fee)
            $receiptsSum = round((float) collect($history)->sum(fn ($h) => $h['amount_paid'] - ($h['gst_amount'] ?? 0)), 2);
            $isFree = ($status === 'free');
            $unreceiptedPaid = $isFree ? 0.0 : round(max(0.0, $paid - $receiptsSum), 2);
            $isFullyPaid = (!$isFree && $pending <= 0.004 && $paid > 0.004);
            $canGeneratePaidInvoice = ($isFullyPaid && $unreceiptedPaid > 0.004);
            $alreadyInvoiced = ($isFullyPaid && $unreceiptedPaid <= 0.004);

            return [
                'receipts_sum'              => $receiptsSum,
                'unreceipted_paid'          => $unreceiptedPaid,
                'is_free'                   => $isFree,
                'is_fully_paid'             => $isFullyPaid,
                'can_generate_paid_invoice' => $canGeneratePaidInvoice,
                'already_invoiced'          => $alreadyInvoiced,
            ];
        };

        // An application still in draft (not submitted) has nothing to collect yet: it is left off the
        // list, unless a fee or a payment is already on it (then it stays, so no money is hidden)
        $isUnbilledDraft = fn ($a) => (float) ($a->product_value ?? 0) <= 0
            && (float) ($a->paid_amount ?? 0) <= 0
            && (float) ($a->pending_amount ?? 0) <= 0;

        // 1. Lease Applications
        $leases = LeaseApplication::where('customer_id', $customer->id)
            ->with(['district', 'surveyNumbers'])
            ->get()
            ->reject(fn ($a) => str_starts_with((string) $a->application_no, 'LA-DRAFT-') && $isUnbilledDraft($a));

        foreach ($leases as $lease) {
            $val     = (float) ($lease->product_value ?? 0);
            $paid    = (float) ($lease->paid_amount ?? 0);
            $pending = ($lease->pending_amount > 0) ? (float) $lease->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $lease->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $sfNos = $lease->surveyNumbers->pluck('survey_no')->filter()->implode(', ');
            $loc = array_filter([$sfNos ? "S.F. {$sfNos}" : null, $lease->village, $lease->taluk, $lease->district?->name]);
            $concessionInfo = implode(', ', $loc) ?: ($lease->quarry_name ?: 'Lease Concession');

            $history = $getHistory('lease', $lease->id);

            $dues[] = [
                'application_type'    => 'lease',
                'application_id'      => $lease->id,
                'reference_number'    => $lease->application_no ?: ('Lease #' . $lease->id),
                'service_label'       => 'Lease Application / Quarry Concession',
                'concession_info'     => $concessionInfo,
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 2. Mining Applications
        $minings = MiningApplication::where('customer_id', $customer->id)
            ->with(['district'])
            ->get()
            ->reject(fn ($a) => $a->status === 'draft' && $isUnbilledDraft($a));

        foreach ($minings as $mining) {
            $val     = (float) ($mining->product_value ?? 0);
            $paid    = (float) ($mining->paid_amount ?? 0);
            $pending = ($mining->pending_amount > 0) ? (float) $mining->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $mining->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $loc = array_filter([$mining->survey_numbers_text ? "S.F. {$mining->survey_numbers_text}" : null, $mining->village, $mining->taluk, $mining->district?->name]);
            $concessionInfo = implode(', ', $loc) ?: 'Mining Plan Area';

            $history = $getHistory('mining', $mining->id);

            $dues[] = [
                'application_type'    => 'mining',
                'application_id'      => $mining->id,
                'reference_number'    => $mining->application_no ?: ('Mining Plan #' . $mining->id),
                'service_label'       => 'Mining Plan Preparation & Processing',
                'concession_info'     => $concessionInfo,
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 3. Environment Projects
        $envs = EnvironmentProject::where('customer_id', $customer->id)
            ->with(['district'])
            ->get()
            ->reject(fn ($a) => str_starts_with((string) $a->project_code, 'ENV-DRAFT-') && $isUnbilledDraft($a));

        foreach ($envs as $env) {
            $val     = (float) ($env->product_value ?? 0);
            $paid    = (float) ($env->paid_amount ?? 0);
            $pending = ($env->pending_amount > 0) ? (float) $env->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $env->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $label = 'Environmental Clearance (' . ($env->category ?: 'EC') . ($env->sub_category ? ' - ' . $env->sub_category : '') . ')';
            $loc = array_filter([$env->location, $env->district?->name]);

            $history = $getHistory('environment', $env->id);

            $dues[] = [
                'application_type'    => 'environment',
                'application_id'      => $env->id,
                'reference_number'    => $env->project_code ?: ('Env #' . $env->id),
                'service_label'       => $label,
                'concession_info'     => implode(', ', $loc) ?: ($env->project_name ?: 'EC Project'),
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 4. PPT Applications
        $ppts = PptApplication::where('customer_id', $customer->id)
            ->with(['district'])
            ->get();

        foreach ($ppts as $ppt) {
            $val     = (float) ($ppt->product_value ?? 0);
            $paid    = (float) ($ppt->paid_amount ?? 0);
            $pending = ($ppt->pending_amount > 0) ? (float) $ppt->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $ppt->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $label = 'SEAC / SEIAA Presentation (' . ($ppt->presentation_stage ?: 'Stage') . ')';
            $loc = array_filter([$ppt->taluk_village, $ppt->district?->name]);

            $history = $getHistory('ppt', $ppt->id);

            $dues[] = [
                'application_type'    => 'ppt',
                'application_id'      => $ppt->id,
                'reference_number'    => $ppt->application_no ?: ('PPT #' . $ppt->id),
                'service_label'       => $label,
                'concession_info'     => implode(', ', $loc) ?: ($ppt->project_name ?: 'Presentation Dossier'),
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 5. DGPS Surveys
        $dgpsSurveys = DgpsSurvey::where('customer_id', $customer->id)->get();

        foreach ($dgpsSurveys as $dgps) {
            $val     = (float) ($dgps->product_value ?? 0);
            $paid    = (float) ($dgps->paid_amount ?? 0);
            $pending = ($dgps->pending_amount > 0) ? (float) $dgps->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $dgps->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $history = $getHistory('dgps', $dgps->id);

            $dues[] = [
                'application_type'    => 'dgps',
                'application_id'      => $dgps->id,
                'reference_number'    => $dgps->survey_no ?: ('DGPS #' . $dgps->id),
                'service_label'       => 'DGPS Demarcation & Boundary Survey',
                'concession_info'     => $dgps->location ?: 'DGPS Survey Ground Area',
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 6. Drone Surveys
        $droneSurveys = DroneSurvey::where('customer_id', $customer->id)->get();

        foreach ($droneSurveys as $drone) {
            $val     = (float) ($drone->product_value ?? 0);
            $paid    = (float) ($drone->paid_amount ?? 0);
            $pending = ($drone->pending_amount > 0) ? (float) $drone->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $drone->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $history = $getHistory('drone', $drone->id);

            $dues[] = [
                'application_type'    => 'drone',
                'application_id'      => $drone->id,
                'reference_number'    => $drone->survey_no ?: ('Drone #' . $drone->id),
                'service_label'       => 'Drone Photogrammetry & Topo Survey',
                'concession_info'     => $drone->location ?: 'UAV Flight Area',
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 7. EC Certificates
        $ecCerts = EcCertificate::where('customer_id', $customer->id)->get();

        foreach ($ecCerts as $ec) {
            $val     = (float) ($ec->product_value ?? 0);
            $paid    = (float) ($ec->paid_amount ?? 0);
            $pending = ($ec->pending_amount > 0) ? (float) $ec->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $ec->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $ref = $ec->ec_ref_no ?: ($ec->parivesh_app_no ?: ('EC Cert #' . $ec->id));
            $info = $ec->parivesh_app_no ? "Parivesh App: {$ec->parivesh_app_no}" : 'Environmental Clearance Certificate';

            $history = $getHistory('ec_certificate', $ec->id);

            $dues[] = [
                'application_type'    => 'ec_certificate',
                'application_id'      => $ec->id,
                'reference_number'    => $ref,
                'service_label'       => 'Environmental Clearance Certificate',
                'concession_info'     => $info,
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // 8. EC Compliances
        $ecCompliances = EcCompliance::where('customer_id', $customer->id)
            ->with(['district'])
            ->get();

        foreach ($ecCompliances as $ecc) {
            $val     = (float) ($ecc->product_value ?? 0);
            $paid    = (float) ($ecc->paid_amount ?? 0);
            $pending = ($ecc->pending_amount > 0) ? (float) $ecc->pending_amount : max(0.0, round($val - $paid, 2));
            $status  = $ecc->payment_status ?: (($pending <= 0 && $paid > 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending'));

            $period = trim(($ecc->compliance_period ?: '') . ' ' . ($ecc->compliance_year ?: ''));
            $loc = array_filter([$ecc->taluk_village, $ecc->district?->name]);

            $history = $getHistory('ec_compliance', $ecc->id);

            $dues[] = [
                'application_type'    => 'ec_compliance',
                'application_id'      => $ecc->id,
                'reference_number'    => $ecc->compliance_no ?: ('EC Compliance #' . $ecc->id),
                'service_label'       => 'Half-Yearly EC Compliance (' . ($period ?: 'Monitoring') . ')',
                'concession_info'     => implode(', ', $loc) ?: ($ecc->project_name ?: 'Compliance Site'),
                'product_value'       => $val,
                'paid_amount'         => $paid,
                'pending_amount'      => $pending,
                'payment_status'      => $status,
                'receipts_count'      => count($history),
                'receipts_history'    => $history,
                'next_installment_no' => count($history) + 1,
            ] + $buildReceiptMetrics($history, $paid, $pending, $status);

            $totalProductValue += $val;
            $totalPaid += $paid;
            $totalPending += $pending;
            if ($pending > 0 || !in_array($status, ['paid', 'free'], true)) {
                $pendingCount++;
            }
        }

        // GST on top of the fee: SGST + CGST at the application's own rates (default 9% + 9%)
        $gstStored = \App\Support\ApplicationGst::storedRates();
        foreach ($dues as &$due) {
            $key = \App\Services\ApplicationCollections::normalizeType($due['application_type']) . '_' . $due['application_id'];
            $isFreeDue = ($due['payment_status'] ?? null) === 'free';
            $rates = $gstStored[$key] ?? \App\Support\ApplicationGst::defaults();
            $gst = $isFreeDue ? ['sgst' => 0.0, 'cgst' => 0.0, 'gst' => 0.0]
                : \App\Support\ApplicationGst::split((float) $due['product_value'], $rates);
            $gstPaid = round((float) collect($due['receipts_history'] ?? [])->sum('gst_amount'), 2);
            $due['sgst_rate']    = $rates['sgst'];
            $due['cgst_rate']    = $rates['cgst'];
            $due['sgst_amount']  = $gst['sgst'];
            $due['cgst_amount']  = $gst['cgst'];
            $due['gst_total']    = $gst['gst'];
            $due['gst_paid']     = $gstPaid;
            $due['gst_pending']  = round(max(0.0, $gst['gst'] - $gstPaid), 2);
            $due['total_value']  = round((float) $due['product_value'] + $gst['gst'], 2); // fee + GST
            $due['fee_pending']  = (float) $due['pending_amount'];
            if ($due['gst_pending'] > 0.004) {
                $totalPending += $due['gst_pending'];
            }
        }
        unset($due);

        return response()->json([
            'success'  => true,
            'customer' => [
                'id'            => $customer->id,
                'customer_name' => $customer->customer_name,
                'company_name'  => $customer->company_name,
                'mobile_num'    => $customer->mobile_num,
                'email'         => $customer->email,
                'gstin'         => $customer->gstin,
                'pan'           => $customer->pan,
                'address'       => $customer->address,
                'district_name' => $customer->district?->name ?? '',
            ],
            'summary' => [
                'total_product_value' => round($totalProductValue, 2),
                'total_paid'          => round($totalPaid, 2),
                'total_pending'       => round($totalPending, 2),
                'dues_count'          => $pendingCount,
            ],
            'dues' => $dues,
        ]);
    }

    /**
     * Store payment collection and atomically synchronize application tables and application_payments.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'customer_id'           => 'required|exists:customers,id',
            'application_type'      => 'required|string|in:lease,mining,environment,ppt,dgps,drone,ec,ec_certificate,ec_compliance,general',
            'application_id'        => 'nullable|required_unless:application_type,general|integer',
            'generate_invoice_only' => 'nullable|boolean',
            'amount_paid'           => 'required_unless:generate_invoice_only,1,true|nullable|numeric|min:0.01',
            'payment_mode'          => 'required|string|in:Cash,Cheque,NEFT/RTGS,UPI/GPay,Other',
            'bank_account_id'       => 'nullable|exists:bank_accounts,id',
            'bank_name'             => 'nullable|string|max:150',
            'reference_number'      => 'nullable|string|max:100',
            'transaction_date'      => 'required|date',
            'notes'                 => 'nullable|string|max:1000',
            'quotation_id'          => 'nullable|exists:quotations,id',
            'sgst_rate'             => 'nullable|numeric|min:0|max:' . \App\Support\ApplicationGst::MAX_RATE,
            'cgst_rate'             => 'nullable|numeric|min:0|max:' . \App\Support\ApplicationGst::MAX_RATE,
        ]);

        $generateInvoiceOnly = $request->boolean('generate_invoice_only');

        // This desk creates the receipt itself, so the automatic one is switched off meanwhile
        \App\Services\AutoInvoice::$suspended = true;
        try {
        $receipt = DB::transaction(function () use ($request, $generateInvoiceOnly) {
            $type = strtolower(trim($request->application_type));
            $amountPaid = round((float) ($request->amount_paid ?? 0), 2);
            $receiptGst = 0.00;
            $previousPaid = 0.00;
            $balanceDue = 0.00;

            $classMap = [
                'lease'          => LeaseApplication::class,
                'mining'         => MiningApplication::class,
                'environment'    => EnvironmentProject::class,
                'ppt'            => PptApplication::class,
                'dgps'           => DgpsSurvey::class,
                'drone'          => DroneSurvey::class,
                'ec'             => EcCertificate::class,
                'ec_certificate' => EcCertificate::class,
                'ec_compliance'  => EcCompliance::class,
            ];

            if ($generateInvoiceOnly) {
                if ($type === 'general' || !isset($classMap[$type]) || !$request->filled('application_id')) {
                    throw ValidationException::withMessages([
                        'application_id' => 'Please select a fully paid application to generate an invoice.',
                    ]);
                }

                $modelClass = $classMap[$type];
                $appModel = $modelClass::where('id', $request->application_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Receipt customer must be the application's customer.
                if (!empty($appModel->customer_id) && (int) $appModel->customer_id !== (int) $request->customer_id) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'The selected customer does not own this application.',
                    ]);
                }

                if (($appModel->payment_status ?? null) === 'free') {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'This application is marked Free (Waived); no invoice or receipt can be generated.',
                    ]);
                }

                $paidVal      = round((float) ($appModel->paid_amount ?? 0), 2);
                $productValue = round((float) ($appModel->product_value ?? 0), 2);
                $pendingVal   = ($appModel->pending_amount > 0)
                    ? round((float) $appModel->pending_amount, 2)
                    : max(0.0, round($productValue - $paidVal, 2));

                if ($paidVal <= 0.004 || $pendingVal > 0.004) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'This application is not fully paid yet. Please enter the amount received to collect payment.',
                    ]);
                }

                $existingReceiptsSum = round((float) PaymentReceipt::where(function ($q) use ($type) {
                        $q->where('application_type', $type);
                        if ($type === 'ec' || $type === 'ec_certificate') {
                            $q->orWhere('application_type', 'ec')->orWhere('application_type', 'ec_certificate');
                        }
                    })
                    ->where('application_id', $appModel->id)
                    ->sum(DB::raw('amount_paid - gst_amount')), 2);

                $unreceiptedPaid = round(max(0.0, $paidVal - $existingReceiptsSum), 2);

                if ($unreceiptedPaid <= 0.004) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Official Receipt & Invoice has already been generated for the full paid amount of this application.',
                    ]);
                }

                $amountPaid   = $unreceiptedPaid;
                $previousPaid = $existingReceiptsSum;
                $balanceDue   = 0.00;

                // Keep application_payments synchronized without incrementing paid_amount
                $appPaymentType = ($type === 'ec_certificate') ? 'ec' : $type;
                ApplicationPayment::updateOrCreate(
                    [
                        'application_type' => $appPaymentType,
                        'application_id'   => $appModel->id,
                    ],
                    [
                        'payable_type'   => get_class($appModel),
                        'payable_id'     => $appModel->id,
                        'product_value'  => $productValue > 0 ? $productValue : $paidVal,
                        'paid_amount'    => $paidVal,
                        'pending_amount' => 0.00,
                        'payment_status' => 'paid',
                    ]
                );
            } elseif ($type !== 'general' && isset($classMap[$type]) && $request->filled('application_id')) {
                $modelClass = $classMap[$type];
                $appModel = $modelClass::where('id', $request->application_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Receipt customer must be the application's customer.
                if (!empty($appModel->customer_id) && (int) $appModel->customer_id !== (int) $request->customer_id) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'The selected customer does not own this application.',
                    ]);
                }

                $previousPaid = (float) ($appModel->paid_amount ?? 0);
                $productValue = (float) ($appModel->product_value ?? 0);

                // GST on top of the fee: SGST + CGST at this application's rates (default 9% + 9%), which
                // this page may change; they may not fall below the GST already received
                $gstPaid = \App\Support\ApplicationGst::paid($type, (int) $appModel->id, true);
                $isFreeApp = ($appModel->payment_status ?? null) === 'free';
                $gstRates = \App\Support\ApplicationGst::rates($type, (int) $appModel->id);
                if (!$isFreeApp && $productValue > 0) {
                    if ($request->filled('sgst_rate') || $request->filled('cgst_rate')) {
                        $gstRates = [
                            'sgst' => round((float) $request->input('sgst_rate', $gstRates['sgst']), 2),
                            'cgst' => round((float) $request->input('cgst_rate', $gstRates['cgst']), 2),
                        ];
                    }
                    $gstTotal = \App\Support\ApplicationGst::split($productValue, $gstRates)['gst'];
                    if ($gstTotal + 0.004 < $gstPaid) {
                        throw ValidationException::withMessages([
                            'amount_paid' => 'GST of ₹' . inr($gstPaid) . ' is already received on this application; SGST + CGST of ₹'
                                . inr($gstTotal) . ' would be less than that.',
                        ]);
                    }
                    \App\Support\ApplicationGst::set($type, (int) $appModel->id, $gstRates['sgst'], $gstRates['cgst']);
                } else {
                    $gstTotal = 0.0;
                }
                $gstPending = round(max(0.0, $gstTotal - $gstPaid), 2);

                // The payment goes to the fee first, the rest to GST
                $feePending = $productValue > 0 ? max(0.00, round($productValue - $previousPaid, 2)) : null;
                $feePart = $feePending === null ? $amountPaid : min($amountPaid, $feePending);
                $gstPart = round($amountPaid - $feePart, 2);

                // No overpayment: amount may not exceed the pending balance (fee + GST).
                if ($feePending !== null && $gstPart > $gstPending + 0.004) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Amount exceeds the pending balance of ₹' . inr($feePending + $gstPending)
                            . ($gstPending > 0 ? ' (fee ₹' . inr($feePending) . ' + GST ₹' . inr($gstPending) . ')' : '') . '.',
                    ]);
                }

                $newPaid = round($previousPaid + $feePart, 2);

                if ($productValue > 0) {
                    $newPending = max(0.00, round($productValue - $newPaid, 2));
                } else {
                    $productValue = $newPaid;
                    $newPending = 0.00;
                }

                $newStatus = ($newPending <= 0.00) ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');

                // Update application table
                $appModel->paid_amount    = $newPaid;
                $appModel->pending_amount = $newPending;
                $appModel->payment_status = $newStatus;
                $appModel->product_value  = $productValue;
                $appModel->save();

                // what is still due after this receipt: the fee and the GST not yet received
                $balanceDue = round($newPending + max(0.0, $gstPending - $gstPart), 2);
                $receiptGst = $gstPart;
                $previousPaid = round($previousPaid + $gstPaid, 2); // everything received before (fee + GST)

                // Synchronize polymorphic application_payments table
                $appPaymentType = ($type === 'ec_certificate') ? 'ec' : $type;
                ApplicationPayment::updateOrCreate(
                    [
                        'application_type' => $appPaymentType,
                        'application_id'   => $appModel->id,
                    ],
                    [
                        'payable_type'   => get_class($appModel),
                        'payable_id'     => $appModel->id,
                        'product_value'  => $productValue,
                        'paid_amount'    => $newPaid,
                        'pending_amount' => $newPending,
                        'payment_status' => $newStatus,
                        'notes'          => trim(($appModel->payment_notes ? $appModel->payment_notes . "\n" : '') .
                            "Payment of ₹" . inr($amountPaid) . " via {$request->payment_mode}" .
                            ($request->reference_number ? " [Ref: {$request->reference_number}]" : '') .
                            " on {$request->transaction_date}"),
                    ]
                );
            }

            // Generate sequential receipt voucher number
            $receiptNumber = PaymentReceipt::generateReceiptNumber();

            $isCash = strtolower(trim((string) $request->payment_mode)) === 'cash';

            if ($isCash) {
                $bankAccountId   = null;
                $bankName        = null;
                $referenceNumber = null;
            } else {
                // Resolve remittance bank account
                $defaultBankId   = BankAccount::where('is_default', true)->value('id') ?? BankAccount::value('id');
                $bankAccountId   = $request->bank_account_id ?: $defaultBankId;
                $bankName        = $request->bank_name;
                $referenceNumber = $request->reference_number;
            }

            $notes = $generateInvoiceOnly && !$request->filled('notes')
                ? 'Official receipt & invoice generated for full payment already recorded in application.'
                : $request->notes;

            // Create immutable PaymentReceipt record
            $receipt = PaymentReceipt::create([
                'receipt_number'   => $receiptNumber,
                'customer_id'      => $request->customer_id,
                'quotation_id'     => $request->quotation_id ?: null,
                'application_type' => $type,
                'application_id'   => ($type !== 'general') ? $request->application_id : null,
                'amount_paid'      => $amountPaid,
                'gst_amount'       => $receiptGst,
                'balance_due'      => $balanceDue,
                'previous_paid'    => $previousPaid,
                'payment_mode'     => $request->payment_mode,
                'bank_account_id'  => $bankAccountId,
                'bank_name'        => $bankName,
                'reference_number' => $referenceNumber,
                'transaction_date' => $request->transaction_date,
                'notes'            => $notes,
                'branch_id'        => Auth::user()?->branch_id,
                'created_by'       => Auth::id(),
            ]);

            // Proforma / Tax / Invoice numbers of this receipt, saved now
            app(\App\Services\InvoiceNumbering::class)->forReceipt($receipt);

            return $receipt;
        });
        } finally {
            \App\Services\AutoInvoice::$suspended = false;
        }

        // Fully paid now: money that was typed in the application's own Payment step gets its receipt too
        $deskType = strtolower(trim((string) $request->application_type));
        $deskModels = ['lease' => LeaseApplication::class, 'mining' => MiningApplication::class, 'environment' => EnvironmentProject::class,
            'ppt' => PptApplication::class, 'dgps' => DgpsSurvey::class, 'drone' => DroneSurvey::class, 'ec' => EcCertificate::class,
            'ec_certificate' => EcCertificate::class, 'ec_compliance' => EcCompliance::class];
        if (!$generateInvoiceOnly && isset($deskModels[$deskType]) && $request->filled('application_id')
            && ($deskApp = $deskModels[$deskType]::find($request->application_id))) {
            \App\Services\AutoInvoice::catchUp($deskApp);
        }

        $successMessage = $generateInvoiceOnly
            ? "Official Receipt & Invoice #{$receipt->receipt_number} successfully generated for already-paid amount of ₹" . inr($receipt->amount_paid) . "."
            : "Payment of ₹" . inr($receipt->amount_paid) . " successfully collected under Official Receipt Voucher #{$receipt->receipt_number}.";

        return redirect()->route('accounts.receipts.show', $receipt->id)
            ->with('success', $successMessage);
    }
}
