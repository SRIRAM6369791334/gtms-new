<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\IssuedInvoice;
use App\Models\PaymentReceipt;
use App\Models\Quotation;
use App\Models\TempProformaInvoice;
use App\Models\TempTaxInvoice;
use App\Models\TempBill;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentReceiptController extends Controller implements HasMiddleware
{
    /**
     * Define route middleware for permission gating.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:receipt.view', only: ['index', 'taxInvoices', 'invoices', 'show', 'print', 'getApplicationReceipts', 'updateBankAccount', 'updateTaxbillLines', 'updateInvoiceContent', 'editInvoice']),
            new Middleware('permission:receipt.edit', only: ['updateBankAccount', 'updateTaxbillLines', 'updateInvoiceContent', 'editInvoice']),
            // The PI page also hosts the Temp PI / TI / Bill tabs
            new Middleware('permission:receipt.view|temp_bill.view', only: ['proformaInvoices']),
        ];
    }

    /**
     * Display a filterable, paginated directory of official money receipt vouchers.
     */
    public function index(Request $request): View
    {
        return $this->renderReceiptsList($request);
    }

    /**
     * Dedicated directory page for Proforma Invoice (PI) records.
     */
    public function proformaInvoices(Request $request): View
    {
        return $this->renderReceiptsList($request, 'proforma');
    }

    /**
     * Dedicated directory page for Tax Invoice (TI) records.
     */
    public function taxInvoices(Request $request): View
    {
        return $this->renderReceiptsList($request, 'tax');
    }

    /**
     * Dedicated directory page for standard Invoice records.
     */
    public function invoices(Request $request): View
    {
        return $this->renderReceiptsList($request, 'taxbill');
    }

    /**
     * Shared directory builder for Payment Receipts and the three split Invoice pages.
     */
    protected function renderReceiptsList(Request $request, ?string $invoiceType = null): View
    {
        $query = PaymentReceipt::with(['customer.district', 'creator', 'branch'])
            ->latest('id');

        // Customer Filter
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Payment Mode Filter
        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', $request->payment_mode);
        }

        // Statutory Application Type Filter
        if ($request->filled('application_type')) {
            $query->where('application_type', $request->application_type);
        }

        // Specific Application ID Filter
        if ($request->filled('application_id')) {
            $query->where('application_id', $request->application_id);
        }

        // Date Range Filtering (accepting start_date/date_from/from_date and end_date/date_to/to_date)
        $startDate = $request->get('start_date', $request->get('date_from', $request->get('from_date')));
        if (!empty($startDate)) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }

        $endDate = $request->get('end_date', $request->get('date_to', $request->get('to_date')));
        if (!empty($endDate)) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        // Search Query (Receipt No, Cheque/UTR, Bank, Customer details - accepting q or search)
        if ($request->filled('q') || $request->filled('search')) {
            $q = trim($request->get('q', $request->get('search')));
            $query->where(function ($sub) use ($q) {
                $sub->where('receipt_number', 'like', "%{$q}%")
                    ->orWhere('reference_number', 'like', "%{$q}%")
                    ->orWhere('bank_name', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($cq) use ($q) {
                        $cq->where('customer_name', 'like', "%{$q}%")
                           ->orWhere('company_name', 'like', "%{$q}%")
                           ->orWhere('mobile_num', 'like', "%{$q}%");
                    });
            });
        }

        // The PI page is shared: receipts need receipt.view, temp documents temp_bill.view
        $canReceipts = (bool) $request->user()?->can('receipt.view');
        $canTemp     = (bool) $request->user()?->can('temp_bill.view');
        if (!$canReceipts) {
            $query->whereRaw('1 = 0');
        }

        // Summary KPI Metrics
        $totalAmountCollected = $canReceipts ? (float) PaymentReceipt::sum('amount_paid') : 0.0;
        $monthToDateCollected = $canReceipts ? (float) PaymentReceipt::whereMonth('transaction_date', date('m'))
            ->whereYear('transaction_date', date('Y'))
            ->sum('amount_paid') : 0.0;
        $totalReceiptsCount   = $canReceipts ? PaymentReceipt::count() : 0;

        $customers = Customer::orderBy('customer_name')->get(['id', 'customer_name', 'company_name']);
        // PI / TI / Invoice pages: one row per project group (Common ID), the
        // latest receipt standing for it; its View / Print open the group popup.
        $groupInfo = [];
        if ($invoiceType) {
            $all = (clone $query)->setEagerLoads([])->get(['id', 'customer_id', 'application_type', 'application_id', 'amount_paid']);
            $keys = \App\Support\ReceiptGroup::keys($all);
            $reps = [];
            foreach ($all as $r) {
                $k = $keys[$r->id];
                if (!isset($reps[$k])) {
                    $reps[$k] = $r->id;
                    $groupInfo[$r->id] = ['count' => 0, 'total' => 0.0, 'common_id' => str_starts_with($k, 'cid:') ? substr($k, strrpos($k, ':') + 1) : null];
                }
                $groupInfo[$reps[$k]]['count']++;
                $groupInfo[$reps[$k]]['total'] += (float) $r->amount_paid;
            }
            $repIds = array_values($reps);
            $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
            $pageIds = array_slice($repIds, ($page - 1) * 15, 15);
            $rows = PaymentReceipt::with(['customer.district', 'creator', 'branch'])->whereIn('id', $pageIds ?: [0])->get()
                ->sortBy(fn ($r) => array_search($r->id, $pageIds))->values();
            $receipts = (new \Illuminate\Pagination\LengthAwarePaginator($rows, count($repIds), 15, $page, [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            ]))->withQueryString();
        } else {
            $receipts = $query->paginate(15)->withQueryString();
        }

        // Precompute installment mapping for paginated receipts to prevent N+1 queries
        $installmentMap = [];
        $uniqueApps = $receipts->filter(fn($r) => $r->application_type && $r->application_id)
            ->map(fn($r) => strtolower(trim($r->application_type)) . '_' . $r->application_id)
            ->unique();

        if ($uniqueApps->isNotEmpty()) {
            $siblingReceipts = PaymentReceipt::where(function ($sub) use ($receipts) {
                foreach ($receipts as $r) {
                    if ($r->application_type && $r->application_id) {
                        $sub->orWhere(function ($q) use ($r) {
                            $type = strtolower(trim($r->application_type));
                            $q->where(function ($tq) use ($type) {
                                $tq->where('application_type', $type);
                                if ($type === 'ec' || $type === 'ec_certificate') {
                                    $tq->orWhere('application_type', 'ec')->orWhere('application_type', 'ec_certificate');
                                }
                            })->where('application_id', $r->application_id);
                        });
                    }
                }
            })->orderBy('id', 'asc')->get(['id', 'application_type', 'application_id']);

            $grouped = $siblingReceipts->groupBy(fn($r) => strtolower(trim($r->application_type === 'ec' ? 'ec_certificate' : $r->application_type)) . '_' . $r->application_id);

            foreach ($grouped as $appKey => $items) {
                $total = $items->count();
                foreach ($items as $idx => $item) {
                    $installmentMap[$item->id] = [
                        'installment' => $idx + 1,
                        'total'       => $total,
                        'label'       => 'Installment #' . ($idx + 1) . ' of ' . $total,
                    ];
                }
            }
        }

        $pageConfigs = [
            'proforma' => [
                'view'           => 'pages.accounts.receipts.proforma',
                'type'           => 'proforma',
                'route'          => 'accounts.receipts.proforma',
                'title'          => 'Proforma Invoice (PI) - GTMS Accounts',
                'heading'        => 'Proforma Invoice (PI)',
                'icon'           => 'fas fa-file-alt',
                'subtitle'       => 'Proforma Invoice (PI) directory, statutory service billing & printable vouchers.',
                'tableTitle'     => 'Proforma Invoice (PI) Register',
                'printLabel'     => 'Print Proforma Invoice (PI)',
                'exportTitle'    => 'Proforma Invoices (PI) Ledger',
                'exportFilename' => 'GTMS_Proforma_Invoices_' . date('Ymd'),
            ],
            'tax' => [
                'view'           => 'pages.accounts.receipts.tax',
                'type'           => 'tax',
                'route'          => 'accounts.receipts.tax',
                'title'          => 'Tax Invoice (TI) - GTMS Accounts',
                'heading'        => 'Tax Invoice (TI)',
                'icon'           => 'fas fa-receipt',
                'subtitle'       => 'Tax Invoice (TI) directory, GST billing records & printable vouchers.',
                'tableTitle'     => 'Tax Invoice (TI) Register',
                'printLabel'     => 'Print Tax Invoice (TI)',
                'exportTitle'    => 'Tax Invoices (TI) Ledger',
                'exportFilename' => 'GTMS_Tax_Invoices_' . date('Ymd'),
            ],
            'taxbill' => [
                'view'           => 'pages.accounts.receipts.invoice',
                'type'           => 'taxbill',
                'route'          => 'accounts.receipts.invoice',
                'title'          => 'Invoice - GTMS Accounts',
                'heading'        => 'Invoice',
                'icon'           => 'fas fa-file-invoice-dollar',
                'subtitle'       => 'Standard GST Invoice directory, billing records & printable vouchers.',
                'tableTitle'     => 'Invoice Register',
                'printLabel'     => 'Print Invoice',
                'exportTitle'    => 'Invoices Ledger',
                'exportFilename' => 'GTMS_Invoices_' . date('Ymd'),
            ],
        ];

        $invoicePage = $invoiceType ? ($pageConfigs[$invoiceType] ?? null) : null;
        $viewName = $invoicePage['view'] ?? 'pages.accounts.receipts.index';

        $tempProformaInvoices = collect();
        if ($invoiceType === 'proforma' && $canTemp) {
            $tempQuery = TempProformaInvoice::with('items')->latest('id');
            if ($request->filled('q') || $request->filled('search')) {
                $tq = trim($request->get('q', $request->get('search')));
                $tempQuery->where(function ($sub) use ($tq) {
                    $sub->where('invoice_no', 'like', "%{$tq}%")
                        ->orWhere('consignee_name', 'like', "%{$tq}%")
                        ->orWhere('contact_person', 'like', "%{$tq}%")
                        ->orWhere('contact_no', 'like', "%{$tq}%")
                        ->orWhere('subject', 'like', "%{$tq}%")
                        ->orWhere('reference_details', 'like', "%{$tq}%");
                });
            }
            $tempProformaInvoices = $tempQuery->get();
        }

        $tempTaxInvoices = collect();
        if ($invoiceType === 'proforma' && $canTemp) {
            $ttQuery = TempTaxInvoice::with('items')->latest('id');
            if ($request->filled('q') || $request->filled('search')) {
                $tq = trim($request->get('q', $request->get('search')));
                $ttQuery->where(function ($sub) use ($tq) {
                    $sub->where('invoice_no', 'like', "%{$tq}%")
                        ->orWhere('consignee_name', 'like', "%{$tq}%")
                        ->orWhere('contact_person', 'like', "%{$tq}%")
                        ->orWhere('contact_no', 'like', "%{$tq}%")
                        ->orWhere('subject', 'like', "%{$tq}%")
                        ->orWhere('reference_details', 'like', "%{$tq}%");
                });
            }
            $tempTaxInvoices = $ttQuery->get();
        }

        $tempBills = collect();
        if ($invoiceType === 'proforma' && $canTemp) {
            $tbQuery = TempBill::with('items')->latest('id');
            if ($request->filled('q') || $request->filled('search')) {
                $tq = trim($request->get('q', $request->get('search')));
                $tbQuery->where(function ($sub) use ($tq) {
                    $sub->where('bill_no', 'like', "%{$tq}%")
                        ->orWhere('consignee_name', 'like', "%{$tq}%")
                        ->orWhere('contact_person', 'like', "%{$tq}%")
                        ->orWhere('contact_no', 'like', "%{$tq}%")
                        ->orWhere('subject', 'like', "%{$tq}%")
                        ->orWhere('reference_details', 'like', "%{$tq}%");
                });
            }
            $tempBills = $tbQuery->get();
        }

        return view($viewName, compact(
            'receipts',
            'customers',
            'totalAmountCollected',
            'monthToDateCollected',
            'totalReceiptsCount',
            'installmentMap',
            'groupInfo',
            'invoicePage',
            'tempProformaInvoices',
            'tempTaxInvoices',
            'tempBills',
            'canReceipts',
            'canTemp'
        ));
    }

    /**
     * Display a dedicated receipt voucher overview in GTMS theme.
     */
    public function show(PaymentReceipt $receipt): View
    {
        $receipt->load(['customer.district', 'creator', 'branch', 'quotation', 'bankAccount']);
        $bankAccounts = BankAccount::where('is_active', true)->orderByDesc('is_default')->get();
        $selectedBankAccount = $receipt->bankAccount ?? BankAccount::where('is_default', true)->first() ?? BankAccount::first();

        // Load complete sibling installment chain for the same application
        $siblingReceipts = collect();
        if ($receipt->application_type && $receipt->application_id) {
            $normType = strtolower(trim($receipt->application_type));
            $siblingReceipts = PaymentReceipt::where('customer_id', $receipt->customer_id)
                ->where(function ($q) use ($normType) {
                    $q->where('application_type', $normType);
                    if ($normType === 'ec' || $normType === 'ec_certificate') {
                        $q->orWhere('application_type', 'ec')->orWhere('application_type', 'ec_certificate');
                    }
                })
                ->where('application_id', $receipt->application_id)
                ->with(['creator'])
                ->orderBy('id', 'asc')
                ->get();
        }

        return view('pages.accounts.receipts.show', compact('receipt', 'siblingReceipts', 'bankAccounts', 'selectedBankAccount'));
    }

    /**
     * Render high-fidelity standalone printable receipt voucher view (A4 and A5 printable formats),
     * or Proforma Invoice (reference PI format) or Tax Invoice (Reference TI format).
     */
    /**
     * Invoices of the same project group (Common ID) as this receipt, for the
     * print popup: print one, a selection, or all of them together.
     */
    public function group(PaymentReceipt $receipt): JsonResponse
    {
        return response()->json(\App\Support\ReceiptGroup::rows($receipt));
    }

    /**
     * One print page holding several receipts' PI / TI / Invoice / Bill, each
     * with its own number, one after another. The page loads each receipt's
     * own print page and takes its document, so every invoice looks and
     * paginates exactly as when printed alone.
     */
    public function combinedPrint(Request $request): View
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1|max:100',
            'ids.*' => 'integer|exists:payment_receipts,id',
            'type'  => 'nullable|in:proforma,tax,taxbill,bill',
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        abort_unless(\App\Support\ReceiptGroup::sameGroup($ids), 422, 'These invoices do not belong to the same application group.');

        $receipts = \App\Support\ReceiptGroup::receipts(PaymentReceipt::findOrFail($ids[0]))
            ->whereIn('id', $ids)->values();
        $type = $data['type'] ?? 'taxbill';

        return view('pages.accounts.receipts.combined_print', compact('receipts', 'type'));
    }

    /** Header fields of a combined invoice the user may change in the popup. */
    protected const COMBINED_FIELDS = ['particulars', 'mineralName', 'locationDetails', 'workOrderVia', 'contactPerson', 'contactNo'];

    /** The receipts picked for a combined invoice, checked to be one customer's one group, in pipeline order. */
    protected function combinedReceipts(array $ids): \Illuminate\Support\Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        abort_unless(\App\Support\ReceiptGroup::sameGroup($ids), 422, 'These invoices do not belong to the same application group.');

        return \App\Support\ReceiptGroup::receipts(PaymentReceipt::findOrFail($ids[0]))
            ->whereIn('id', $ids)->values()
            ->each(fn ($r) => $r->load([
                'customer.district', 'customer.mineral',
                'customer.miningApplications.district', 'customer.miningApplications.mineral',
                'customer.leaseApplications', 'customer.environmentProjects', 'customer.ecCertificates',
                'customer.ecCompliances', 'customer.pptApplications', 'customer.dgpsSurveys', 'customer.droneSurveys',
                'quotation.items', 'bankAccount', 'quotation.bankAccount',
            ]));
    }

    /** Same selection of receipts = same signature = same combined invoice numbers. */
    protected static function combinedSignature(\Illuminate\Support\Collection $receipts): string
    {
        return sha1('combined:' . $receipts->pluck('id')->sort()->implode(','));
    }

    /** The bank each receipt was paid to (as on its own print page), without repeats. */
    protected function combinedBanks(\Illuminate\Support\Collection $receipts): \Illuminate\Support\Collection
    {
        $default = BankAccount::where('is_active', true)->orderByDesc('is_default')->first();
        return $receipts
            ->map(fn ($r) => $r->bankAccount ?? $r->quotation?->bankAccount ?? $default)
            ->filter()->unique('id')->values();
    }

    /**
     * One invoice made from several receipts, for each document (PI, TI, Invoice, Bill):
     * the letterhead, consignee, bank and signature once; one Description row per
     * application (its part payments added into one amount); one Total, GST and Grand Total.
     * Each receipt's own saved (edited) invoice content is what gets added.
     *
     * @return array{docs: array<string, array>, defaults: array<string, string>, differs: array<string, bool>}
     */
    protected function combinedDocs(\Illuminate\Support\Collection $receipts): array
    {
        $per = [];
        foreach ($receipts as $r) {
            $per[$r->id] = $this->issuedInvoiceDocs($r, $this->buildReceiptInvoiceData($r, 'auto'), 'auto');
        }
        $byApp = $receipts->groupBy(fn ($r) => $r->application_type . ':' . $r->application_id);
        $noKey = ['proforma' => 'piInvoiceNo', 'tax' => 'tiInvoiceNo', 'taxbill' => 'invInvoiceNo', 'bill' => 'piInvoiceNo'];
        $short = fn ($no) => \Illuminate\Support\Str::afterLast((string) $no, '/');

        $docs = [];
        $defaults = [];
        $differs = [];
        foreach (self::DOC_TYPES as $doc) {
            $all = $receipts->map(fn ($r) => $per[$r->id][$doc]);
            $items = [];
            $sl = 1;
            $cgst = 0.0;
            $sgst = 0.0;
            foreach ($byApp as $group) {
                // Part payments of one application: one row. Each part's invoice is for that
                // payment only (see forPayment), so the parts' amounts are added.
                $merged = [];
                foreach ($group as $r) {
                    foreach ($per[$r->id][$doc]['items'] ?? [] as $it) {
                        $k = mb_strtolower(trim(($it['service_name'] ?? '') . '|' . implode('|', $it['bullets'] ?? [])));
                        $merged[$k] ??= ['item' => $it, 'amounts' => []];
                        $merged[$k]['amounts'][] = round((float) $it['amount'], 2);
                    }
                }
                // GST rate of the application's latest invoice
                $last = $per[$group->last()->id][$doc];
                $lastSub = (float) ($last['subtotal'] ?? 0);
                $cRate = $lastSub > 0 ? (float) ($last['cgst'] ?? 0) / $lastSub : 0.0;
                $sRate = $lastSub > 0 ? (float) ($last['sgst'] ?? 0) / $lastSub : 0.0;

                $nos = $group->map(fn ($r) => $short($per[$r->id][$doc][$noKey[$doc]] ?? ''))->filter()->unique()->implode(', ');
                foreach ($merged as $m) {
                    $it = $m['item'];
                    $it['amount'] = round(array_sum($m['amounts']), 2);
                    $it['sl'] = $sl++;
                    $it['ref'] = trim(($it['ref'] ?? '') . ($nos !== '' ? ' · Inv: ' . $nos : ''), ' ·');
                    $items[] = $it;
                    $cgst += $it['amount'] * $cRate;
                    $sgst += $it['amount'] * $sRate;
                }
            }

            $subtotal = round(collect($items)->sum('amount'), 2);
            $cgst = round($cgst, 2);
            $sgst = round($sgst, 2);
            $grandTotal = round($subtotal + $cgst + $sgst, 2);

            $data = $all->first();
            foreach (self::COMBINED_FIELDS as $field) {
                $values = $all->map(fn ($d) => trim((string) ($d[$field] ?? '')))->unique()->values();
                $differs[$field] = ($differs[$field] ?? false) || $values->count() > 1;
                $data[$field] = $values->count() === 1 ? $values->first() : ($defaults[$field] ?? null);
            }
            if ($doc === 'proforma') {
                // fields that differ between the invoices start from a general value the user can change
                $defaults = [
                    'particulars'     => $differs['particulars'] ? 'Statutory Mining Consultancy, Mine Planning & Environmental Clearance Services' : $data['particulars'],
                    'mineralName'     => $differs['mineralName'] ? (string) $all->first()['mineralName'] : $data['mineralName'],
                    'locationDetails' => $differs['locationDetails'] ? (string) $all->first()['locationDetails'] : $data['locationDetails'],
                    'workOrderVia'    => $differs['workOrderVia'] ? '—' : $data['workOrderVia'],
                    'contactPerson'   => $data['contactPerson'] ?? (string) $all->first()['contactPerson'],
                    'contactNo'       => $data['contactNo'] ?? (string) $all->first()['contactNo'],
                ];
            }
            $docs[$doc] = array_merge($data, [
                'items'          => $items,
                'piItems'        => $items,
                'tiBullets'      => collect($items)->flatMap(fn ($i) => $i['bullets'] ?? [])->values()->all(),
                'subtotal'       => $subtotal,
                'cgst'           => $cgst,
                'sgst'           => $sgst,
                'sgstRate'       => null, // the printed rate follows the amounts (the parts may differ)
                'cgstRate'       => null,
                'grandTotal'     => $grandTotal,
                'amountInWords'  => Quotation::convertToIndianCurrencyWords($grandTotal),
                'isConsolidated' => true,
                'billGst'        => $doc === 'bill' ? $all->every(fn ($d) => !empty($d['billGst'])) : ($data['billGst'] ?? null),
            ], $defaults);
        }

        return ['docs' => $docs, 'defaults' => $defaults, 'differs' => $differs];
    }

    /**
     * Popup: what the combined invoice of these receipts would show (fields the user may
     * change, banks, amount), and its numbers if it was already created.
     */
    public function combinedPrefill(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:2|max:100',
            'ids.*' => 'integer|exists:payment_receipts,id',
        ]);
        $receipts = $this->combinedReceipts($data['ids']);
        $built = $this->combinedDocs($receipts);
        $existing = IssuedInvoice::where('source', 'combined')
            ->where('customer_id', $receipts->first()->customer_id)
            ->where('signature', self::combinedSignature($receipts))
            ->get()->keyBy('invoice_type');
        $saved = $existing['proforma']->snapshot['fields'] ?? [];
        $last = $receipts->max(fn ($r) => optional($r->transaction_date)->toDateString()) ?: now()->toDateString();

        return response()->json([
            'fields'   => array_merge($built['defaults'], array_intersect_key($saved, $built['defaults'])),
            'date'     => $existing->isNotEmpty() ? $existing['proforma']->invoice_date->toDateString() : $last,
            'differs'  => $built['differs'],
            'banks'    => $this->combinedBanks($receipts)->map(fn ($b) => $b->bank_name . ' (..' . substr((string) $b->account_number, -4) . ')')->all(),
            'total'    => $built['docs']['proforma']['grandTotal'],
            'rows'     => count($built['docs']['proforma']['items']),
            'existing' => $existing->isEmpty() ? null : [
                'id'      => $existing['proforma']->id,
                'numbers' => $existing->map(fn ($i) => $i->invoice_no)->all(),
            ],
        ]);
    }

    /** Create (or update) the combined invoice of these receipts and give its print page. */
    public function combinedStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'                    => 'required|array|min:2|max:100',
            'ids.*'                  => 'integer|exists:payment_receipts,id',
            'date'                   => 'required|date',
            'type'                   => 'nullable|in:proforma,tax,taxbill,bill',
            'fields'                 => 'nullable|array',
            'fields.particulars'     => 'nullable|string|max:500',
            'fields.mineralName'     => 'nullable|string|max:120',
            'fields.locationDetails' => 'nullable|string|max:500',
            'fields.workOrderVia'    => 'nullable|string|max:200',
            'fields.contactPerson'   => 'nullable|string|max:200',
            'fields.contactNo'       => 'nullable|string|max:60',
        ]);
        $receipts = $this->combinedReceipts($data['ids']);
        $date = \Carbon\Carbon::parse($data['date']);
        $fields = array_map(fn ($v) => trim((string) $v), \Illuminate\Support\Arr::only($data['fields'] ?? [], self::COMBINED_FIELDS));

        $set = DB::transaction(function () use ($receipts, $date, $fields) {
            // two users (or a double click) creating the same selection at once: the second waits
            // here until the first has its numbers, then finds and reuses them (no second set)
            $locked = PaymentReceipt::whereIn('id', $receipts->pluck('id'))->orderBy('id')->lockForUpdate()->get(['id']);
            abort_unless($locked->count() === $receipts->count(), 409, 'A selected receipt is no longer available. Refresh and try again.');
            $set = app(\App\Services\InvoiceNumbering::class)
                ->forCombined((int) $receipts->first()->customer_id, self::combinedSignature($receipts), $date);
            foreach ($set as $invoice) {
                $invoice->update([
                    'invoice_date' => $date->toDateString(),
                    'snapshot'     => ['receipt_ids' => $receipts->pluck('id')->all(), 'fields' => $fields],
                ]);
            }
            return $set;
        });

        return response()->json([
            'url'     => route('accounts.receipts.combined-invoice', ['invoice' => $set['proforma']->id, 'type' => $data['type'] ?? 'proforma']),
            'numbers' => collect($set)->map(fn ($i) => $i->invoice_no)->all(),
        ]);
    }

    /** Print page of a combined invoice: the receipt print page with one merged invoice per document. */
    public function combinedInvoice(IssuedInvoice $invoice): View
    {
        abort_unless($invoice->source === 'combined' && $invoice->invoice_type === 'proforma', 404);
        $ids = $invoice->snapshot['receipt_ids'] ?? [];
        abort_if(count($ids) < 2, 404);
        $receipts = $this->combinedReceipts($ids);

        $set = IssuedInvoice::where('source', 'combined')
            ->where('customer_id', $invoice->customer_id)
            ->where('signature', $invoice->signature)
            ->get()->keyBy('invoice_type');
        $fields = array_filter($invoice->snapshot['fields'] ?? [], fn ($v) => $v !== null && $v !== '');

        $docData = [];
        foreach ($this->combinedDocs($receipts)['docs'] as $doc => $d) {
            $docData[$doc] = array_merge($d, $fields, [
                'piInvoiceNo'  => $set['proforma']->invoice_no,
                'tiInvoiceNo'  => $set['tax']->invoice_no ?? $set['proforma']->invoice_no,
                'invInvoiceNo' => $set['taxbill']->invoice_no ?? $set['proforma']->invoice_no,
                'invoiceDate'  => $invoice->invoice_date->format('d/m/Y'),
            ]);
        }

        $banks = $this->combinedBanks($receipts);
        $combined = [
            'receipts' => $receipts,
            'banks'    => $banks,
            'refs'     => $receipts->pluck('receipt_number')->implode(', '),
        ];
        $receipt = $receipts->last();
        $receipt->payment_mode = $receipts->every(fn ($r) => strtolower(trim((string) $r->payment_mode)) === 'cash') ? 'cash' : 'bank';
        $selectedBankAccount = $banks->first();
        $bankAccounts = $banks;
        $invoiceData = $docData['proforma'];
        $activeScope = 'auto';
        $activeType = request('type', 'proforma');
        if (!in_array($activeType, self::DOC_TYPES, true)) {
            $activeType = 'proforma';
        }

        return view('pages.accounts.receipts.print', compact(
            'receipt', 'invoiceData', 'docData', 'activeType', 'activeScope', 'selectedBankAccount', 'bankAccounts', 'combined'
        ));
    }

    public function print(PaymentReceipt $receipt): View
    {
        $receipt->load([
            'customer.district',
            'customer.mineral',
            'customer.miningApplications.district',
            'customer.miningApplications.mineral',
            'customer.leaseApplications',
            'customer.environmentProjects',
            'customer.ecCertificates',
            'customer.ecCompliances',
            'customer.pptApplications',
            'customer.dgpsSurveys',
            'customer.droneSurveys',
            'creator',
            'branch',
            'quotation.items',
            'bankAccount',
            'quotation.bankAccount',
        ]);

        $bankAccounts = BankAccount::where('is_active', true)->orderByDesc('is_default')->get();

        $bankAccountId = request('bank_account_id');
        $selectedBankAccount = null;
        if ($bankAccountId) {
            $selectedBankAccount = $bankAccounts->firstWhere('id', (int)$bankAccountId) ?? BankAccount::find($bankAccountId);
        }
        if (!$selectedBankAccount && $receipt->bank_account_id) {
            $selectedBankAccount = $receipt->bankAccount;
        }
        if (!$selectedBankAccount && $receipt->quotation?->bank_account_id) {
            $selectedBankAccount = $receipt->quotation->bankAccount;
        }
        if (!$selectedBankAccount) {
            $selectedBankAccount = $bankAccounts->firstWhere('is_default', true) ?? $bankAccounts->first();
        }

        $activeScope = request('scope', 'auto');
        if (!in_array($activeScope, ['auto', 'single', 'consolidated'], true)) {
            $activeScope = 'auto';
        }
        // Each document (PI, TI, Invoice, Bill) prints from its own saved content
        $docData = $this->issuedInvoiceDocs($receipt, $this->buildReceiptInvoiceData($receipt, $activeScope), $activeScope);
        $invoiceData = $docData['proforma'];
        // Proforma Invoice is shown first (default); Tax Invoice second
        $activeType = request('type', request('format', 'proforma'));
        if (!in_array($activeType, ['tax', 'proforma', 'taxbill', 'bill'])) {
            $activeType = 'proforma';
        }

        return view('pages.accounts.receipts.print', compact(
            'receipt',
            'invoiceData',
            'docData',
            'activeType',
            'activeScope',
            'selectedBankAccount',
            'bankAccounts'
        ));
    }

    /**
     * Full page to edit the content of this receipt's issued PI / TI / Invoice
     * (one scope). Saving goes through updateInvoiceContent().
     */
    public function editInvoice(PaymentReceipt $receipt): View
    {
        $receipt->load([
            'customer.district',
            'customer.mineral',
            'customer.miningApplications.district',
            'customer.miningApplications.mineral',
            'customer.leaseApplications',
            'customer.environmentProjects',
            'customer.ecCertificates',
            'customer.ecCompliances',
            'customer.pptApplications',
            'customer.dgpsSurveys',
            'customer.droneSurveys',
            'quotation.items',
        ]);

        $activeScope = request('scope', 'auto');
        if (!in_array($activeScope, ['auto', 'single', 'consolidated'], true)) {
            $activeScope = 'auto';
        }
        $activeType = request('type', 'tax');
        if (!in_array($activeType, ['tax', 'proforma', 'taxbill', 'bill'], true)) {
            $activeType = 'tax';
        }
        $base = $this->buildReceiptInvoiceData($receipt, $activeScope);
        $docDefaults = \Illuminate\Support\Arr::only($base, ['workOrderVia', 'contactPerson', 'contactNo', 'authLines']);
        $docData = $this->issuedInvoiceDocs($receipt, $base, $activeScope);
        $invoiceData = $docData[$activeType];
        $billHalfRate = self::billHalfRate($docData['proforma']);
        $lineDetails = $receipt->taxbill_line_details[$activeScope] ?? [];
        // Which other documents have the same content as this one right now
        $sameAs = collect($docData)->except($activeType)
            ->map(fn ($d) => self::contentOf($d) == self::contentOf($invoiceData))->all();

        // Where "Back" and "Save & View" go: the print page of each document
        $returnUrls = collect(['proforma', 'tax', 'taxbill', 'bill'])->mapWithKeys(fn ($type) => [$type => route('accounts.receipts.print', array_filter([
            'receipt'         => $receipt->id,
            'type'            => $type,
            'scope'           => $activeScope === 'auto' ? null : $activeScope,
            'bank_account_id' => request()->integer('bank_account_id') ?: null,
        ]))])->all();
        $returnUrl = $returnUrls[$activeType];
        // The same page for another document of this receipt (the switcher)
        $editUrls = collect(self::DOC_TYPES)->mapWithKeys(fn ($type) => [$type => route('accounts.receipts.edit-invoice', array_filter([
            'receipt'         => $receipt->id,
            'type'            => $type,
            'scope'           => $activeScope === 'auto' ? null : $activeScope,
            'from'            => in_array(request('from'), ['pi-list', 'ti-list', 'inv-list', 'receipt-list', 'ledger'], true) ? request('from') : null,
            'bank_account_id' => request()->integer('bank_account_id') ?: null,
        ]))])->all();

        // Opened from a list (Proforma / Tax Invoice / Invoice / Receipts) or the Customer Ledger: Back / Cancel return to that list
        $backUrl = $returnUrl;
        $backLabel = null;
        if (request('from') === 'pi-list') {
            $backUrl = route('accounts.receipts.proforma', array_filter(['tab' => ['tax' => 'tax', 'taxbill' => 'invoice', 'bill' => 'bill'][$activeType] ?? null]));
            $backLabel = $activeType === 'tax' ? 'Tax Invoice List' : 'Proforma Invoice List';
        } elseif (request('from') === 'ti-list') {
            $backUrl = route('accounts.receipts.tax');
            $backLabel = 'Tax Invoice List';
        } elseif (request('from') === 'inv-list') {
            $backUrl = route('accounts.receipts.invoice');
            $backLabel = 'Invoice List';
        } elseif (request('from') === 'receipt-list') {
            $backUrl = route('accounts.receipts.index');
            $backLabel = 'Receipts List';
        } elseif (request('from') === 'ledger' && $receipt->customer) {
            $backUrl = route('accounts.ledger.show', $receipt->customer->slug ?: $receipt->customer->id);
            $backLabel = 'Customer Ledger';
        }

        return view('pages.accounts.receipts.edit_invoice', compact('receipt', 'invoiceData', 'activeScope', 'activeType', 'returnUrl', 'returnUrls', 'backUrl', 'backLabel', 'docDefaults', 'lineDetails', 'sameAs', 'editUrls', 'billHalfRate'));
    }

    /** Keys of the saved content of one document (items, amounts, particulars, reference). */
    protected const SNAPSHOT_KEYS = ['items', 'piItems', 'tiBullets', 'subtotal', 'cgst', 'sgst', 'sgstRate', 'cgstRate', 'grandTotal', 'amountInWords',
        'particulars', 'locationDetails', 'mineralName', 'districtName', 'isConsolidated', 'customerAppsCount'];

    /** The four documents of a receipt. The Bill has no invoice number of its own: its content is kept on the Proforma row. */
    protected const DOC_TYPES = ['proforma', 'tax', 'taxbill', 'bill'];

    /** SGST (= CGST) rate a Bill uses when its GST box is ticked: the PI's own rate, else 9%. */
    public static function billHalfRate(array $piData): float
    {
        $sub = (float) ($piData['subtotal'] ?? 0);
        $cgst = (float) ($piData['cgst'] ?? 0);
        return $sub > 0 && $cgst > 0 ? round($cgst / $sub, 4) : 0.09;
    }

    /** What a document prints, for comparing two documents. */
    protected static function contentOf(array $data): array
    {
        return \Illuminate\Support\Arr::only($data, ['items', 'subtotal', 'particulars', 'locationDetails', 'mineralName', 'districtName']);
    }

    /** Where a document's content is saved: its IssuedInvoice row and the key inside its snapshot. */
    protected static function snapshotSlot(string $doc, string $scope): array
    {
        return $doc === 'bill' ? ['proforma', 'bill:' . $scope] : [$doc, $scope];
    }

    /**
     * An invoice not edited yet is for this payment only: the lines of the invoice issued for the
     * application's value, at the amount this receipt received for the fee (its GST part apart),
     * with SGST / CGST at the same rates. So an advance of ₹25,000 is invoiced ₹25,000 + GST, the
     * next part at its own amount, and so on (PI, TI, Invoice and Bill alike).
     * Kept as they are: an invoice edited and saved ('edited'), a combined (consolidated)
     * invoice, a receipt with no application, and content that is not the application's value.
     */
    protected static function forPayment(PaymentReceipt $receipt, array $snap, string $scope): array
    {
        if (!empty($snap['edited']) || $scope === 'consolidated' || empty($receipt->application_id) || empty($snap['items'])) {
            return $snap;
        }
        $paid = round((float) $receipt->amount_paid - (float) ($receipt->gst_amount ?? 0), 2);
        $sub = round((float) ($snap['subtotal'] ?? collect($snap['items'])->sum('amount')), 2);
        if ($paid <= 0 || $sub <= 0 || $paid > $sub - 0.005) {
            return $snap;
        }
        // only the invoice made for the application's value (now, or when this receipt was made)
        $value = (float) ($receipt->application?->product_value ?? 0);
        $valueThen = round((float) $receipt->previous_paid + (float) $receipt->amount_paid + (float) $receipt->balance_due
            - (float) ($receipt->gst_amount ?? 0), 2);
        if (abs($sub - $value) >= 0.01 && abs($sub - $valueThen) >= 0.01) {
            return $snap;
        }
        // the lines share the payment as they share the value; the last line takes the rounding
        $items = array_values($snap['items']);
        $left = $paid;
        foreach ($items as $i => $it) {
            $amt = $i === count($items) - 1 ? $left : round((float) $it['amount'] * $paid / $sub, 2);
            $items[$i]['amount'] = round($amt, 2);
            $left = round($left - $amt, 2);
        }
        $sgst = round($paid * (float) ($snap['sgst'] ?? 0) / $sub, 2);
        $cgst = round($paid * (float) ($snap['cgst'] ?? 0) / $sub, 2);
        $grand = round($paid + $sgst + $cgst, 2);
        return array_merge($snap, [
            'items'         => $items,
            'piItems'       => $items,
            'subtotal'      => $paid,
            'sgst'          => $sgst,
            'cgst'          => $cgst,
            'grandTotal'    => $grand,
            'amountInWords' => Quotation::convertToIndianCurrencyWords($grand),
        ]);
    }

    /**
     * Saved invoice numbers, date and content of this receipt, per document. The numbers
     * are issued once (per type, per financial year); the first print freezes the amounts,
     * so a reprint shows exactly the same invoice. Each document (PI, TI, Invoice, Bill)
     * can then be edited on its own; one never edited prints the Proforma's content.
     *
     * @return array<string, array> proforma / tax / taxbill / bill => invoice data
     */
    protected function issuedInvoiceDocs(PaymentReceipt $receipt, array $data, string $scope): array
    {
        $set = app(\App\Services\InvoiceNumbering::class)->forReceipt($receipt);

        if (!isset(($set['proforma']->snapshot ?? [])[$scope])) {
            $frozen = \Illuminate\Support\Arr::only($data, self::SNAPSHOT_KEYS);
            foreach ($set as $invoice) {
                $snapshot = $invoice->snapshot ?? [];
                if (!isset($snapshot[$scope])) {
                    $snapshot[$scope] = $frozen;
                    $invoice->update(['snapshot' => $snapshot]);
                }
            }
        }
        $shared = $set['proforma']->snapshot[$scope];

        $fixed = [
            'piInvoiceNo'  => $set['proforma']->invoice_no,
            'tiInvoiceNo'  => $set['tax']->invoice_no,
            'invInvoiceNo' => $set['taxbill']->invoice_no,
            'invoiceDate'  => $set['proforma']->invoice_date->format('d/m/Y'),
        ];

        $docs = [];
        foreach (self::DOC_TYPES as $doc) {
            [$row, $key] = self::snapshotSlot($doc, $scope);
            $own = self::forPayment($receipt, $set[$row]->snapshot[$key] ?? $shared, $scope);
            // the rate printed follows the frozen amounts: an invoice frozen before rates were
            // saved must not take today's application rate (e.g. 0% after its GST was switched off)
            $docs[$doc] = array_merge($data, ['sgstRate' => null, 'cgstRate' => null], $own, $fixed);
        }
        return $docs;
    }

    /** The Proforma's data (kept for callers that need one set). */
    protected function applyIssuedInvoices(PaymentReceipt $receipt, array $data, string $scope): array
    {
        return $this->issuedInvoiceDocs($receipt, $data, $scope)['proforma'];
    }

    /**
     * Edit the content of an issued PI / TI / Invoice (one scope). The invoice
     * numbers and date stay; items, particulars and location are replaced in the
     * saved snapshot and the totals are recalculated at the invoice's GST rate.
     */
    public function updateInvoiceContent(Request $request, PaymentReceipt $receipt): JsonResponse
    {
        if ($request->has('customerGstin')) {
            $rawGstin = strtoupper(trim((string) $request->input('customerGstin')));
            $request->merge(['customerGstin' => $rawGstin === '' ? null : $rawGstin]);
        }

        $data = $request->validate([
            'scope'                 => 'required|in:auto,single,consolidated',
            // The document being edited; without it (older screens) all four change
            'doc'                   => 'nullable|in:proforma,tax,taxbill,bill',
            // Other documents to give the same content (items, particulars, reference)
            'also'                  => 'nullable|array|max:3',
            'also.*'                => 'distinct|in:proforma,tax,taxbill,bill',
            // Bill only: add GST (SGST + CGST at the PI's rate) to this Bill
            'billGst'               => 'sometimes|boolean',
            'customerGstin'         => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'particulars'           => 'nullable|string|max:500',
            'locationDetails'       => 'nullable|string|max:1000',
            'mineralName'           => 'nullable|string|max:150',
            'districtName'          => 'nullable|string|max:150',
            'items'                 => 'required|array|list|min:1|max:50',
            'items.*'               => 'required|array:orig,service_name,ref,sac,bullets,amount,hsn,qty',
            'items.*.orig'          => 'nullable|integer|min:0',
            'items.*.service_name'  => 'required|string|max:255',
            'items.*.ref'           => 'nullable|string|max:255',
            'items.*.sac'           => ['nullable', 'string', 'regex:/\A[0-9]{1,8}\z/'],
            'items.*.bullets'       => 'nullable|array|list|max:20',
            'items.*.bullets.*'     => 'required|string|max:500',
            'items.*.amount'        => ['required', 'numeric', 'min:0', 'max:9999999999'],
            // Invoice (tax bill) only: HSN and Qty of each line
            'items.*.hsn'           => ['nullable', 'string', 'regex:/\A[0-9]{1,8}\z/'],
            'items.*.qty'           => ['nullable', 'numeric', 'gt:0', 'regex:/\A[0-9]{1,12}(?:\.[0-9]{1,12})?\z/'],
            // Document-wise details; blank = the default (from the receipt / customer)
            'docs'                  => 'sometimes|array:workOrderVia,contactPerson,contactNo,authLines',
            'docs.workOrderVia'     => 'nullable|string|max:255',
            'docs.contactPerson'    => 'nullable|string|max:150',
            'docs.contactNo'        => 'nullable|string|max:60',
            'docs.authLines'        => 'nullable|array|list|max:6',
            'docs.authLines.*'      => 'nullable|string|max:150',
        ], [
            'customerGstin.regex'           => 'Enter a valid 15-character GSTIN (e.g. 33AAQFG5164R1ZN).',
            'items.*.service_name.required' => 'Every item needs a service name.',
            'items.*.sac.regex'             => 'SAC / HSN must be digits only (up to 8).',
            'items.*.hsn.regex'             => 'HSN must be digits only (up to 8).',
            'items.*.qty.gt'                => 'Qty must be more than 0.',
            'items.*.qty.regex'             => 'Qty must be a number, e.g. 1 or 2.5.',
            'docs.authLines.max'            => 'Work Authorized By can have up to 6 lines.',
            'docs.workOrderVia.max'         => 'Work Order Via can be up to 255 characters.',
            'docs.contactPerson.max'        => 'Contact Person can be up to 150 characters.',
            'docs.contactNo.max'            => 'Contact No can be up to 60 characters.',
        ]);
        $scope = $data['scope'];

        $labels = ['proforma' => 'PI', 'tax' => 'TI', 'taxbill' => 'Invoice', 'bill' => 'Bill'];
        $main = $data['doc'] ?? null;
        $targets = $main === null
            ? self::DOC_TYPES
            : array_values(array_unique(array_merge([$main], $data['also'] ?? [])));

        $result = DB::transaction(function () use ($receipt, $data, $scope, $main, $targets, $labels) {
            $invoices = IssuedInvoice::where('receipt_id', $receipt->id)->lockForUpdate()->get()->keyBy('invoice_type');
            $shared = $invoices->get('proforma')?->snapshot[$scope] ?? null;
            abort_if(!$shared || empty($shared['items']), 409, 'Open the invoice print once before editing it.');

            // If customer currently has no GSTIN saved, automatically persist the entered GSTIN on the customer
            $customerGstin = $data['customerGstin'] ?? null;
            $customerSavedGstin = null;
            if ($customerGstin !== null && $receipt->customer_id) {
                $lockedCustomer = Customer::query()->lockForUpdate()->find($receipt->customer_id);
                if ($lockedCustomer && trim((string) $lockedCustomer->gstin) === '') {
                    $lockedCustomer->gstin = $customerGstin;
                    $lockedCustomer->save();
                    $customerSavedGstin = $customerGstin;
                }
            }

            $items = [];
            foreach ($data['items'] as $i => $row) {
                $items[] = [
                    'sl'           => $i + 1,
                    'service_name' => trim($row['service_name']),
                    'ref'          => trim((string) ($row['ref'] ?? '')),
                    'sac'          => trim((string) ($row['sac'] ?? '')),
                    'bullets'      => array_values(array_filter(array_map('trim', $row['bullets'] ?? []), 'strlen')),
                    'amount'       => round((float) $row['amount'], 2),
                ];
            }
            $subtotal = round(collect($items)->sum('amount'), 2);

            $snapshots = $invoices->map(fn ($invoice) => $invoice->snapshot ?? [])->all();
            $saved = [];
            foreach ($targets as $doc) {
                [$row, $key] = self::snapshotSlot($doc, $scope);
                if (!isset($snapshots[$row])) continue;
                $old = self::forPayment($receipt, $snapshots[$row][$key] ?? $shared, $scope);

                // Keep the document's own GST rate (from its quotation or 18%). The Bill has no GST
                // unless its GST box is ticked; then it uses the PI's rate.
                $oldSub = (float) ($old['subtotal'] ?? 0);
                $billGst = $doc === 'bill'
                    ? (bool) (($doc === $main && array_key_exists('billGst', $data)) ? $data['billGst'] : ($old['billGst'] ?? false))
                    : false;
                if ($doc === 'bill') {
                    $halfRate = $billGst ? self::billHalfRate($shared) : 0.0;
                    $sRate = $halfRate;
                    $cRate = $halfRate;
                } else {
                    // SGST and CGST each at its own rate (they may differ, set on Record Payment)
                    $cRate = $oldSub > 0 ? ((float) ($old['cgst'] ?? 0)) / $oldSub : 0.09;
                    $sRate = $oldSub > 0 ? ((float) ($old['sgst'] ?? 0)) / $oldSub : 0.09;
                }
                $cgst = round($subtotal * $cRate, 2);
                $sgstAmt = round($subtotal * $sRate, 2);
                $grandTotal = round($subtotal + $cgst + $sgstAmt, 2);

                $new = array_merge($old, [
                    'items'           => $items,
                    'piItems'         => $items,
                    'tiBullets'       => collect($items)->flatMap(fn ($it) => $it['bullets'])->values()->all(),
                    'subtotal'        => $subtotal,
                    'cgst'            => $cgst,
                    'sgst'            => $sgstAmt,
                    'grandTotal'      => $grandTotal,
                    'amountInWords'   => Quotation::convertToIndianCurrencyWords($grandTotal),
                    'particulars'     => trim((string) ($data['particulars'] ?? '')),
                    'locationDetails' => trim((string) ($data['locationDetails'] ?? '')),
                    'mineralName'     => trim((string) ($data['mineralName'] ?? '')),
                    'districtName'    => trim((string) ($data['districtName'] ?? '')),
                ]);
                if ($doc === 'bill') {
                    $new['billGst'] = $billGst;
                }
                if (array_key_exists('customerGstin', $data)) {
                    if ($customerGstin === null) {
                        unset($new['customerGstin']);
                    } else {
                        $new['customerGstin'] = $customerGstin;
                    }
                }
                $new['edited'] = true; // saved by hand: printed as it is (see forPayment)

                // Document-wise details belong to the document being edited (all of them on older screens):
                // a value replaces the default, blank brings the default back
                if (array_key_exists('docs', $data) && ($main === null || $doc === $main)) {
                    $docs = $data['docs'] ?? [];
                    foreach (['workOrderVia', 'contactPerson', 'contactNo'] as $field) {
                        $value = trim((string) ($docs[$field] ?? ''));
                        if ($value === '') unset($new[$field]); else $new[$field] = $value;
                    }
                    $authLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $docs['authLines'] ?? []), 'strlen'));
                    if ($authLines === []) unset($new['authLines']); else $new['authLines'] = $authLines;
                }

                $snapshots[$row][$key] = $new;
                $oldTotal = $doc === 'bill' && empty($old['billGst']) ? ($old['subtotal'] ?? 0) : ($old['grandTotal'] ?? 0);
                $saved[$doc] = ['old' => (float) $oldTotal, 'new' => $grandTotal, 'data' => $new];
            }
            foreach ($invoices as $type => $invoice) {
                if ($snapshots[$type] !== ($invoice->snapshot ?? [])) {
                    $invoice->update(['snapshot' => $snapshots[$type]]);
                }
            }

            // Invoice HSN / Qty lines (only when the Invoice itself changed): as sent from
            // the Invoice's edit page, otherwise they follow their items (new items start empty)
            if (in_array('taxbill', $targets, true)) {
                $lockedReceipt = PaymentReceipt::query()->lockForUpdate()->findOrFail($receipt->id);
                $details = $lockedReceipt->taxbill_line_details ?? [];
                $sentLines = collect($data['items'])->contains(fn ($row) => array_key_exists('hsn', $row) || array_key_exists('qty', $row));
                if ($sentLines) {
                    $details[$scope] = array_map(fn ($row) => [
                        'hsn' => ($hsn = trim((string) ($row['hsn'] ?? ''))) === '' ? null : $hsn,
                        'qty' => ($qty = trim((string) ($row['qty'] ?? ''))) === '' ? '1' : $qty,
                    ], $data['items']);
                    $lockedReceipt->taxbill_line_details = $details;
                    $lockedReceipt->save();
                } elseif (isset($details[$scope])) {
                    $details[$scope] = array_map(
                        fn ($row) => isset($row['orig']) ? ($details[$scope][$row['orig']] ?? ['hsn' => null, 'qty' => '1']) : ['hsn' => null, 'qty' => '1'],
                        $data['items']
                    );
                    $lockedReceipt->taxbill_line_details = $details;
                    $lockedReceipt->save();
                }
            }

            $numbers = ['proforma' => $invoices->get('proforma')?->invoice_no, 'tax' => $invoices->get('tax')?->invoice_no,
                        'taxbill' => $invoices->get('taxbill')?->invoice_no, 'bill' => $receipt->receipt_number];
            \App\Models\ActivityLog::create([
                'loggable_type' => PaymentReceipt::class,
                'loggable_id'   => $receipt->id,
                'user_id'       => auth()->id(),
                'action'        => 'Invoice Content Edited',
                'description'   => sprintf(
                    '%s content edited (%s scope): %d item(s); %s; by %s.',
                    implode(' / ', array_map(fn ($doc) => $labels[$doc] . ' ' . ($numbers[$doc] ?? '-'), array_keys($saved))),
                    $scope,
                    count($items),
                    implode(', ', array_map(fn ($doc, $t) => $labels[$doc] . ' Rs. ' . inr($t['old']) . ' -> Rs. ' . inr($t['new']), array_keys($saved), $saved)),
                    auth()->user()->name ?? 'user'
                ),
                'ip_address'    => request()->ip(),
            ]);

            $activeResult = $saved[$main ?? 'proforma'] ?? reset($saved);
            $activeResult['customerSavedGstin'] = $customerSavedGstin;
            return $activeResult;
        });

        $savedLabels = array_map(fn ($doc) => $labels[$doc], $targets);
        $msg = 'Saved: ' . implode(', ', $savedLabels) . '. Invoice numbers and date are unchanged.';
        if (!empty($result['customerSavedGstin'])) {
            $msg = 'Saved: ' . implode(', ', $savedLabels) . '. Customer GSTIN (' . $result['customerSavedGstin'] . ') also saved to customer profile.';
        }
        return response()->json([
            'success'            => true,
            'message'            => $msg,
            'saved'              => $targets,
            'grandTotal'         => $result['data']['grandTotal'],
            'customerSavedGstin' => $result['customerSavedGstin'] ?? null,
        ]);
    }

    public function updateTaxbillLines(Request $request, PaymentReceipt $receipt): JsonResponse
    {
        $scope = $request->validate(['scope' => 'required|in:auto,single,consolidated'])['scope'];
        $issued = IssuedInvoice::where('receipt_id', $receipt->id)
            ->where('invoice_type', 'proforma')
            ->first();
        $taxbill = IssuedInvoice::where('receipt_id', $receipt->id)->where('invoice_type', 'taxbill')->first();
        $items = $taxbill?->snapshot[$scope]['items'] ?? $issued?->snapshot[$scope]['items'] ?? [];
        abort_if($items === [], 409, 'Reopen the invoice before editing its lines.');

        $lines = $request->validate([
            'lines' => ['required', 'array', 'list', 'size:' . count($items)],
            'lines.*' => ['required', 'array:hsn,qty'],
            'lines.*.hsn' => ['nullable', 'string', 'regex:/\A[0-9]{1,8}\z/'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'regex:/\A[0-9]{1,12}(?:\.[0-9]{1,12})?\z/'],
        ])['lines'];

        DB::transaction(function () use ($receipt, $scope, $lines) {
            $lockedReceipt = PaymentReceipt::query()->lockForUpdate()->findOrFail($receipt->id);
            $details = $lockedReceipt->taxbill_line_details ?? [];
            $details[$scope] = $lines;
            $lockedReceipt->taxbill_line_details = $details;
            $lockedReceipt->save();
        });

        return response()->json(['success' => true]);
    }

    /**
     * Update the assigned Remittance Bank Account for the given Payment Receipt.
     */
    public function updateBankAccount(Request $request, PaymentReceipt $receipt): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ], ['bank_account_id.required' => 'Select a bank account.']);

        $receipt->bank_account_id = $validated['bank_account_id'];
        $receipt->save();

        $bank = BankAccount::find($validated['bank_account_id']);
        $message = 'Official remittance bank account updated to ' . $bank->bank_name . '.';

        // The receipt page submits a normal form: go back to the receipt, not to raw JSON
        if (!$request->expectsJson()) {
            return redirect()->route('accounts.receipts.show', $receipt->id)->with('success', $message);
        }

        return response()->json([
            'success'      => true,
            'message'      => $message,
            'bank_account' => [
                'id'             => $bank->id,
                'bank_name'      => $bank->bank_name,
                'account_name'   => $bank->account_name,
                'account_number' => $bank->account_number,
                'ifsc_code'      => $bank->ifsc_code,
                'branch_name'    => $bank->branch_name,
                'is_default'     => (bool)$bank->is_default,
            ],
        ]);
    }

    /**
     * Assemble dynamic Proforma & Tax Invoice data for the given Payment Receipt.
     * Supports Single-Application Auto-Fit Mode and Consolidated Multi-Application Mode.
     */
    protected function buildReceiptInvoiceData(PaymentReceipt $receipt, string $scope = 'auto'): array
    {
        $customer = $receipt->customer;
        $customer?->loadMissing([
            'district',
            'mineral',
            'miningApplications.district',
            'miningApplications.mineral',
            'leaseApplications',
            'environmentProjects',
            'ecCertificates',
            'ecCompliances',
            'pptApplications',
            'dgpsSurveys',
            'droneSurveys',
        ]);

        $miningApp = $customer?->miningApplications?->first();
        $leaseApp = $customer?->leaseApplications?->first();
        // Real values only: nothing is invented when a detail is not recorded
        $app = $receipt->application;
        $districtName = $app?->district?->name
            ?: ($customer?->district?->name ?: ($miningApp?->district?->name ?: ''));
        $mineralName = $app?->mineral?->name
            ?: ($customer?->mineral?->name ?: ($miningApp?->mineral?->name ?: ''));

        // Location & concession site details, from this application's own record
        $surveyNo = trim((string) ($app?->survey_numbers_text ?? ($app?->survey_numbers ?? '')));
        $extentHa = trim((string) ($app?->area_extent_ha ?? ''));
        $village = trim((string) ($app?->village ?? ''));
        $taluk = trim((string) ($app?->taluk ?? ''));

        $locParts = [];
        if ($surveyNo !== '') { $locParts[] = "at S.F.Nos. {$surveyNo}"; }
        if ($extentHa !== '') { $locParts[] = "over an extent of {$extentHa} Hectares"; }
        $place = array_filter([
            $village !== '' ? "{$village} Village" : null,
            $taluk !== '' ? "{$taluk} Taluk" : null,
            $districtName !== '' ? "{$districtName} District" : null,
        ]);
        if ($place) { $locParts[] = 'of ' . implode(', ', $place); }
        $locationDetails = $locParts ? implode(', ', $locParts) . '.' : '';

        $type = strtolower(trim($receipt->application_type ?: 'general'));

        // Count customer's applications across all 8 modules
        $customerAppsCount = 0;
        if ($customer) {
            $customerAppsCount = $customer->miningApplications->count() +
                $customer->leaseApplications->count() +
                $customer->environmentProjects->count() +
                $customer->dgpsSurveys->count() +
                $customer->droneSurveys->count() +
                $customer->pptApplications->count() +
                $customer->ecCertificates->count() +
                $customer->ecCompliances->count();
        }

        $isConsolidated = ($scope === 'consolidated') || ($scope === 'auto' && $type === 'general' && $customerAppsCount > 1);

        $items = [];
        $particulars = 'Statutory Mining Technical Consultancy Services';

        if ($isConsolidated && $customerAppsCount > 0) {
            $particulars = 'Statutory Turnkey Mining Consultancy, Concession Processing, Mine Planning & Environmental Clearances';
            $sl = 1;

            // 1. Lease Applications
            if ($customer->leaseApplications->isNotEmpty()) {
                $targetLease = $customer->leaseApplications->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->leaseApplications->first();
                $val = (float)($targetLease->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetLease, $customer, 'lease', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'Preparation of Mining Lease Application & Revenue Scrutiny',
                    'ref'          => 'App Ref: ' . ($targetLease->application_no ?: '#' . $targetLease->id),
                    'sac'          => '998341',
                    'bullets'      => [
                        'Scrutiny of revenue records (Patta, Chitta, Adangal, Combined FMB Sketch)',
                        'Combined village cadastral map & MMS online portal statutory filing',
                    ],
                    'gst_app'      => ['lease', (int) ($targetLease?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 2. Mining Plan
            if ($customer->miningApplications->isNotEmpty()) {
                $targetMining = $customer->miningApplications->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->miningApplications->first();
                $val = (float)($targetMining->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetMining, $customer, 'mining', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'Preparation of Mining Plan & Progressive Mine Closure Plan (PMCP)',
                    'ref'          => trim(($targetMining->survey_numbers_text ? 'S.F.Nos: ' . $targetMining->survey_numbers_text : 'App Ref: ' . ($targetMining->application_no ?: '#' . $targetMining->id)) . ($targetMining->area_extent_ha ? ' (' . $targetMining->area_extent_ha . ' Ha)' : '')),
                    'sac'          => '998343',
                    'bullets'      => [
                        'Topographical field investigation & geological reserve calculation',
                        '5-Year production schedule & 6 hard copies submitted to Dept of Geology & Mining',
                    ],
                    'gst_app'      => ['mining', (int) ($targetMining?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 3. DGPS Survey
            if ($customer->dgpsSurveys->isNotEmpty()) {
                $targetDgps = $customer->dgpsSurveys->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->dgpsSurveys->first();
                $val = (float)($targetDgps->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetDgps, $customer, 'dgps', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'DGPS Boundary Land Survey & Pillar Coordinate Demarcation',
                    'ref'          => 'Survey Ref: ' . ($targetDgps->survey_no ?: '#' . $targetDgps->id),
                    'sac'          => '998341',
                    'bullets'      => [
                        'Differential GPS baseline static observation & precision coordinate fixing',
                        'Geo-referenced KML file preparation & certified cadastral boundary demarcation map',
                    ],
                    'gst_app'      => ['dgps', (int) ($targetDgps?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 4. Drone Survey
            if ($customer->droneSurveys->isNotEmpty()) {
                $targetDrone = $customer->droneSurveys->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->droneSurveys->first();
                $val = (float)($targetDrone->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetDrone, $customer, 'drone', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'Drone Aerial Photogrammetry Survey & 3D Volumetric Computation',
                    'ref'          => 'Flight Ref: ' . ($targetDrone->survey_no ?: '#' . $targetDrone->id),
                    'sac'          => '998342',
                    'bullets'      => [
                        'DGCA-compliant UAV aerial photogrammetry survey of quarry concession area',
                        'High-resolution orthomosaic, Digital Elevation Model (DEM) & cut-fill volume report',
                    ],
                    'gst_app'      => ['drone', (int) ($targetDrone?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 5. Environmental Clearance (EC) Project
            if ($customer->environmentProjects->isNotEmpty() || $customer->ecCertificates->isNotEmpty()) {
                $targetEnv = $customer->environmentProjects->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->environmentProjects->first();
                $val = (float)($targetEnv?->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetEnv, $customer, 'environment', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'Environmental Clearance (EC) Project Formulation, Form-1 & EMP',
                    'ref'          => 'Project Code: ' . ($targetEnv?->project_code ?: 'EC-PARIVESH'),
                    'sac'          => '998349',
                    'bullets'      => [
                        'Form-1, Form-2, Pre-Feasibility Report (PFR) & Baseline Environmental Management Plan',
                        'Online portal submission on PARIVESH (MoEFCC / SEIAA-TN)',
                    ],
                    'gst_app'      => ['environment', (int) ($targetEnv?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 6. PPT Presentation
            if ($customer->pptApplications->isNotEmpty()) {
                $targetPpt = $customer->pptApplications->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->pptApplications->first();
                $val = (float)($targetPpt->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetPpt, $customer, 'ppt', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'PPT Statutory Presentation Formulation & SEAC Appraisal Defense',
                    'ref'          => 'PPT Ref: #' . $targetPpt->id,
                    'sac'          => '998311',
                    'bullets'      => [
                        'SEAC appraisal slide deck formulation & expert committee queries defense',
                    ],
                    'gst_app'      => ['ppt', (int) ($targetPpt?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }

            // 7. EC Compliance
            if ($customer->ecCompliances->isNotEmpty()) {
                $targetEcc = $customer->ecCompliances->firstWhere(fn($x) => (float)($x->product_value ?? 0) > 0) ?: $customer->ecCompliances->first();
                $val = (float)($targetEcc->product_value ?? 0);
                $val = \App\Support\InvoicePricing::resolve($targetEcc, $customer, 'ec_compliance', $val);
                $items[] = [
                    'sl'           => $sl++,
                    'service_name' => 'Half-Yearly EC Compliance Monitoring & NABL Lab Environmental Testing',
                    'ref'          => 'Compliance Ref: ' . ($targetEcc->compliance_no ?: '#' . $targetEcc->id) . ' (' . $targetEcc->compliance_period . ' ' . $targetEcc->compliance_year . ')',
                    'sac'          => '998349',
                    'bullets'      => [
                        'NABL ambient air, water, noise environmental testing & Parivesh portal filing',
                    ],
                    'gst_app'      => ['ec_compliance', (int) ($targetEcc?->id ?? 0)], // the application whose GST rates apply
                    'amount'       => $val,
                ];
            }
            // Items with no recorded fee and no quotation (or Free) are not invoiced: no invented prices
            $items = array_values(array_filter($items, fn ($i) => ($i['amount'] ?? 0) > 0));
            foreach ($items as $i => $row) { $items[$i]['sl'] = $i + 1; }
        } else {
            // SINGLE APPLICATION AUTO-FIT MODE
            // The billed value, else everything this receipt paid plus what is still due: never an invented figure
            $amount = (float) ($app?->product_value ?? 0);
            if ($amount <= 0) {
                $amount = round((float) $receipt->amount_paid + (float) $receipt->balance_due, 2);
            }

            if ($type === 'lease') {
                $particulars = 'Mining Lease Application, Revenue Scrutiny & Statutory MMS Filing';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Preparation of Mining Lease Application & Revenue Documentation',
                    'ref'          => 'Application No: ' . ($app?->application_no ?: '#' . $receipt->application_id),
                    'sac'          => '998341',
                    'bullets'      => [
                        'Scrutiny of revenue records (Patta, Chitta, Adangal, Combined FMB Sketch)',
                        'Revenue inspection assistance, affidavit verification & MMS online portal statutory filing',
                        'Follow-up with Department of Geology and Mining for field inspection scrutiny',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'mining') {
                $particulars = 'Preparation of Mining Plan and Progressive Mine Closure Plan (PMCP)';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Preparation of Mining Plan & Progressive Mine Closure Plan (PMCP)',
                    'ref'          => trim(($app?->survey_numbers_text ? 'S.F.Nos: ' . $app->survey_numbers_text : 'App Ref: ' . ($app?->application_no ?: '#' . $receipt->application_id)) . ($app?->area_extent_ha ? ' (' . $app->area_extent_ha . ' Ha)' : '')),
                    'sac'          => '998343',
                    'bullets'      => [
                        'Topographical survey data collection at proposed mine lease area',
                        'Geological reserve estimation, 5-year production scheduling & PMCP under Rule 41 of TNMMCR, 1959',
                        'Six hard copies of Mining Plan and submission to Department of Geology & Mining for approval',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'dgps') {
                $particulars = 'DGPS Land Boundary Survey & Pillar Coordinate Demarcation Plan';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'DGPS Land Boundary Survey & Pillar Coordinate Demarcation',
                    'ref'          => 'Survey Ref: ' . ($app?->survey_no ?: '#' . $receipt->application_id),
                    'sac'          => '998341',
                    'bullets'      => [
                        'Differential GPS baseline static observation & high-precision pillar coordinate fixing',
                        'Boundary demarcation and contour mapping on concession perimeter',
                        'Geo-referenced KML file overlaid with Survey of India Topo-sheet and certified survey sketch',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'drone') {
                $particulars = 'Drone Aerial Photogrammetry Survey & 3D Topographical Volumetric Modeling';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Drone Aerial Photogrammetry Survey & 3D Topographical Volumetric Modeling',
                    'ref'          => 'Flight Ref: ' . ($app?->survey_no ?: '#' . $receipt->application_id),
                    'sac'          => '998342',
                    'bullets'      => [
                        'DGCA-compliant UAV aerial photogrammetry survey of quarry concession area',
                        'High-resolution orthomosaic map & Digital Elevation Model (DEM / DTM) generation',
                        'Precise cut-and-fill volumetric excavation computation report & aerial inspection video',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'environment' || $type === 'ec' || $type === 'ec_certificate') {
                $particulars = 'Environmental Clearance (EC) Project Formulation, Form-1, Form-2 & Baseline EMP';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Environmental Clearance (EC) Project Formulation, Form-1, Form-2 & EMP',
                    'ref'          => 'Ref: ' . ($app?->project_code ?? ($app?->ec_ref_no ?: '#' . $receipt->application_id)),
                    'sac'          => '998349',
                    'bullets'      => [
                        'Preparation of statutory Form-1, Form-2, Pre-Feasibility Report (PFR) & Baseline EMP',
                        'Online portal submission on PARIVESH (MoEFCC / SEIAA-TN)',
                        'Thirteen report copies of POD submission to State Appraisal Committee & SEIAA liaison',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'ppt') {
                $particulars = 'SEAC / SEIAA Statutory Technical Presentation & Defense Dossier';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'PPT Statutory Presentation Formulation & SEAC Appraisal Defense',
                    'ref'          => 'PPT Ref: #' . ($app?->id ?: $receipt->application_id),
                    'sac'          => '998311',
                    'bullets'      => [
                        'Comprehensive appraisal slide deck formulation & SEAC queries liaison',
                        'Technical defense presentation in front of State Appraisal Committee',
                    ],
                    'amount'       => $amount,
                ];
            } elseif ($type === 'ec_compliance') {
                $particulars = 'Half-Yearly Environmental Compliance Monitoring & Environmental Testing';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Half-Yearly Environmental Compliance Monitoring & Testing',
                    'ref'          => 'Compliance Ref: ' . ($app?->compliance_no ?: '#' . $receipt->application_id) . ' (' . ($app?->compliance_period ?: '') . ' ' . ($app?->compliance_year ?: '') . ')',
                    'sac'          => '998349',
                    'bullets'      => [
                        'Ambient air, water, and noise monitoring by NABL accredited testing laboratory',
                        'Preparation of half-yearly compliance report & Parivesh portal filing',
                    ],
                    'amount'       => $amount,
                ];
            } else {
                $particulars = 'Statutory Mining Technical Consultation Services';
                $items[] = [
                    'sl'           => 1,
                    'service_name' => 'Statutory Mining Consultancy, Mineral Concession & Technical Advisory',
                    'ref'          => 'Payment Ref: ' . $receipt->receipt_number,
                    'sac'          => '9983',
                    'bullets'      => [
                        'Statutory mining plan processing, revenue scrutiny & field survey liaison',
                        'Statutory documentation and regulatory compliance retainer',
                    ],
                    'amount'       => $amount,
                ];
            }
        }

        // Totals calculation
        // Item amounts are base prices (exclusive of GST). SGST + CGST are added on top at each
        // application's own rates (default 9% + 9%, changed on Record Payment).
        $grossTotal = collect($items)->sum('amount');
        $sgstRate = null; $cgstRate = null; // one rate for the whole invoice, when all its items share it
        if ($receipt->quotation && !$isConsolidated && (float)$receipt->quotation->subtotal > 0) {
            $subtotal = (float)$receipt->quotation->subtotal;
            $cgst = (float)$receipt->quotation->tax_amount / 2;
            $sgst = (float)$receipt->quotation->tax_amount / 2;
            $grandTotal = (float)$receipt->quotation->total_amount;
        } else {
            $subtotal = round($grossTotal, 2);
            $ownRates = ($app && !$isConsolidated && $type !== 'general')
                ? \App\Support\ApplicationGst::rates($type, (int) $app->getKey())
                : \App\Support\ApplicationGst::defaults();
            $sgst = 0.0; $cgst = 0.0; $usedRates = [];
            foreach ($items as $it) {
                $r = !empty($it['gst_app'][1])
                    ? \App\Support\ApplicationGst::rates($it['gst_app'][0], (int) $it['gst_app'][1])
                    : $ownRates;
                $usedRates[$r['sgst'] . '/' . $r['cgst']] = $r;
                $part = \App\Support\ApplicationGst::split((float) $it['amount'], $r);
                $sgst += $part['sgst'];
                $cgst += $part['cgst'];
            }
            $sgst = round($sgst, 2);
            $cgst = round($cgst, 2);
            if (count($usedRates) <= 1) {
                $one = $usedRates ? reset($usedRates) : $ownRates;
                $sgstRate = $one['sgst']; $cgstRate = $one['cgst'];
            }
            $grandTotal = round($subtotal + $cgst + $sgst, 2);
        }

        $amountInWords = Quotation::convertToIndianCurrencyWords($grandTotal);

        return [
            'customer'          => $customer,
            'districtName'      => $districtName,
            'mineralName'       => $mineralName,
            'locationDetails'   => $locationDetails,
            'particulars'       => $particulars,
            'isConsolidated'    => $isConsolidated,
            'customerAppsCount' => $customerAppsCount,
            'items'             => $items,
            'piItems'           => $items,
            'tiBullets'         => collect($items)->flatMap(fn($i) => $i['bullets'])->values()->all(),
            'subtotal'          => $subtotal,
            'cgst'              => $cgst,
            'sgst'              => $sgst,
            'sgstRate'          => $sgstRate,
            'cgstRate'          => $cgstRate,
            'grandTotal'        => $grandTotal,
            'amountInWords'     => $amountInWords,
            'piInvoiceNo'       => 'GTMS/' . (date('Y') . '-' . substr(date('Y') + 1, 2)) . '/PI' . str_pad($receipt->id, 3, '0', STR_PAD_LEFT),
            'tiInvoiceNo'       => 'GTMS/' . date('M') . '/' . date('Y') . '/' . str_pad($receipt->id, 3, '0', STR_PAD_LEFT),
            'invoiceDate'       => $receipt->transaction_date ? $receipt->transaction_date->format('d/m/Y') : date('d/m/Y'),
            'workOrderVia'      => $receipt->reference_number ? 'Ref: ' . $receipt->reference_number : '—',
            'contactPerson'     => $customer?->customer_name ?: 'Authorized Representative',
            'contactNo'         => $customer?->mobile_num ?: '—',
            'authLines'         => ['Dr.S. Karuppannan,', 'Managing Partner,', 'Geo Technical Mining Solutions.'],
            'sealImageUrl'      => \App\Http\Controllers\Accounts\InvoiceSealController::getCustomSealUrl(),
        ];
    }

    /**
     * AJAX endpoint: Retrieve full payment & installment history for a specific application.
     */
    public function getApplicationReceipts(string $type, $id): JsonResponse
    {
        $type = strtolower(trim($type));
        $classMap = [
            'lease'          => \App\Models\LeaseApplication::class,
            'mining'         => \App\Models\MiningApplication::class,
            'environment'    => \App\Models\EnvironmentProject::class,
            'ppt'            => \App\Models\PptApplication::class,
            'dgps'           => \App\Models\DgpsSurvey::class,
            'drone'          => \App\Models\DroneSurvey::class,
            'ec'             => \App\Models\EcCertificate::class,
            'ec_certificate' => \App\Models\EcCertificate::class,
            'ec_compliance'  => \App\Models\EcCompliance::class,
        ];

        $appModel = null;
        if (isset($classMap[$type])) {
            $appModel = $classMap[$type]::find($id);
        }

        $receipts = PaymentReceipt::where(function ($q) use ($type) {
                $q->where('application_type', $type);
                if ($type === 'ec' || $type === 'ec_certificate') {
                    $q->orWhere('application_type', 'ec')->orWhere('application_type', 'ec_certificate');
                }
            })
            ->where('application_id', $id)
            ->with(['creator'])
            ->orderBy('id', 'asc')
            ->get();

        $productValue = (float) ($appModel->product_value ?? ($receipts->last()?->balance_due ? $receipts->sum('amount_paid') + $receipts->last()->balance_due : $receipts->sum('amount_paid')));
        $totalPaid = (float) ($appModel->paid_amount ?? $receipts->sum('amount_paid'));
        $pendingAmount = (float) ($appModel->pending_amount ?? ($receipts->last()?->balance_due ?? 0));

        // GST on top of the fee: value, paid and pending below include it (fee + GST)
        $feeValue = $productValue;
        $gst = ['sgst' => 0.0, 'cgst' => 0.0, 'gst' => 0.0];
        $gstRates = ['sgst' => 0.0, 'cgst' => 0.0];
        if ($appModel && ($appModel->payment_status ?? null) !== 'free') {
            $gstRates = \App\Support\ApplicationGst::rates($type, (int) $id);
            $gst = \App\Support\ApplicationGst::split($feeValue, $gstRates);
            $gstPaid = round((float) $receipts->sum('gst_amount'), 2);
            $productValue = round($feeValue + $gst['gst'], 2);
            $totalPaid = round($totalPaid + $gstPaid, 2);
            $pendingAmount = round($pendingAmount + max(0.0, $gst['gst'] - $gstPaid), 2);
        }

        $totalCount = $receipts->count();
        $installments = $receipts->map(function ($r, $index) use ($totalCount) {
            return [
                'id'               => $r->id,
                'installment_no'   => $index + 1,
                'installment_label'=> 'Installment #' . ($index + 1) . ' of ' . $totalCount,
                'receipt_number'   => $r->receipt_number,
                'amount_paid'      => (float) $r->amount_paid,
                'gst_amount'       => (float) ($r->gst_amount ?? 0),
                'previous_paid'    => (float) ($r->previous_paid ?? 0),
                'balance_due'      => (float) ($r->balance_due ?? 0),
                'balance_after'    => (float) ($r->balance_due ?? 0),
                'payment_mode'     => $r->payment_mode,
                'bank_name'        => $r->bank_name,
                'reference_number' => $r->reference_number,
                'transaction_date' => $r->transaction_date ? $r->transaction_date->format('Y-m-d') : ($r->created_at ? $r->created_at->format('Y-m-d') : ''),
                'formatted_date'   => $r->transaction_date ? $r->transaction_date->format('d M Y') : ($r->created_at ? $r->created_at->format('d M Y') : ''),
                'notes'            => $r->notes,
                'creator_name'     => $r->creator?->name ?? 'System',
                'view_url'         => route('accounts.receipts.show', $r->id),
                'print_url'        => route('accounts.receipts.print', $r->id),
            ];
        });

        return response()->json([
            'success'      => true,
            'application'  => [
                'type'             => $type,
                'id'               => (int) $id,
                'reference'        => $receipts->first()?->application_reference ?? (ucfirst($type) . ' #' . $id),
                'product_value'    => $productValue, // fee + GST
                'fee'              => $feeValue,
                'sgst_rate'        => $gstRates['sgst'],
                'cgst_rate'        => $gstRates['cgst'],
                'gst'              => $gst['gst'],
                'total_paid'       => $totalPaid,
                'pending_amount'   => $pendingAmount,
                'payment_status'   => (($appModel->payment_status ?? null) === 'free') ? 'free' : (($pendingAmount <= 0 && $totalPaid > 0) ? 'paid' : ($totalPaid > 0 ? 'partial' : 'pending')),
                'total_installments'=> $totalCount,
                'next_installment' => $totalCount + 1,
            ],
            'installments' => $installments,
            // the same figures at the top level (read this way by the ledger's history window)
            'product_value'       => $productValue,
            'paid_amount'         => $totalPaid,
            'pending_amount'      => $pendingAmount,
            'total_installments'  => $totalCount,
            'next_installment_no' => $totalCount + 1,
        ]);
    }
}
