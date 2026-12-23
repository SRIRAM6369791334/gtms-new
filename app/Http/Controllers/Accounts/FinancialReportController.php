<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\ApplicationPayment;
use App\Models\Customer;
use App\Models\PaymentReceipt;
use App\Models\Quotation;
use App\Services\ApplicationCollections;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller implements HasMiddleware
{
    public function __construct(private ApplicationCollections $collections)
    {
    }

    /**
     * Define route middleware for permission gating.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:account.view'),
        ];
    }

    /**
     * Display the centralized financial reporting dashboard.
     * Features 4 KPI summary cards, multi-parametric filter bar, and paginated transaction table.
     */
    public function index(Request $request): View
    {
        // 1. KPI Summary Metrics
        // Collected = receipts + amounts paid inside applications (no receipt)
        $direct = $this->collections->directPayments();
        $totalCollectedAllTime = round((float) PaymentReceipt::query()->sum('amount_paid') + (float) $direct->sum('direct_paid'), 2);
        $totalCollectedMtd = round((float) PaymentReceipt::query()->whereMonth('transaction_date', date('m'))
            ->whereYear('transaction_date', date('Y'))
            ->sum('amount_paid')
            + (float) $direct->filter(fn ($a) => $a->direct_date && $a->direct_date->isSameMonth(now()))->sum('direct_paid'), 2);

        $totalOutstandingReceivables = $this->outstandingReceivables();

        $totalQuotationsCount = Quotation::count();
        $totalQuotationsValue = (float) Quotation::sum('total_amount');
        $quotationStatusCounts = Quotation::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();

        $kpis = [
            'total_collected'   => $totalCollectedAllTime,
            'mtd_collected'     => $totalCollectedMtd,
            'total_outstanding' => $totalOutstandingReceivables,
            'quotations_count'  => $totalQuotationsCount,
            'quotations_value'  => $totalQuotationsValue,
            'quotations_by_status' => $quotationStatusCounts,
        ];

        // 2. Build multi-dimensional analytics for charts (Week, Year, District, User, Module, Mode)
        $analytics = $this->buildAnalyticsData($request);

        // 3. Build filtered transactions query
        $query = $this->buildFilteredQuery($request);

        // 4. Paginated results
        $receipts = $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // 5. Dropdown list of customers
        $customers = Customer::orderBy('customer_name')
            ->get(['id', 'customer_name', 'company_name', 'mimas_no']);

        return view('pages.accounts.reports.index', compact(
            'receipts',
            'customers',
            'kpis',
            'analytics'
        ));
    }

    /**
     * Native Streamed CSV download using Symfony StreamedResponse.
     * Applies identical multi-parametric filter criteria and streams data with UTF-8 BOM and chunking.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        $timestamp = date('Ymd_His');
        $fileName = "GTMS_Financial_Report_{$timestamp}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel compatibility
            fputs($handle, "\xEF\xBB\xBF");

            // CSV Header Row
            fputcsv($handle, [
                'Receipt No',
                'Date',
                'Customer Name',
                'Company Name',
                'Application Type',
                'Application Ref',
                'Payment Mode',
                'Bank Name',
                'Reference / UTR',
                'Amount Paid (INR)',
                'Balance Due (INR)',
                'Recorded By',
                'Notes',
            ]);

            // Stream chunks to ensure zero memory bloat
            $query->chunk(250, function ($receipts) use ($handle) {
                foreach ($receipts as $receipt) {
                    $dateStr = $receipt->transaction_date
                        ? $receipt->transaction_date->format('Y-m-d')
                        : ($receipt->created_at ? $receipt->created_at->format('Y-m-d') : '');

                    $appTypeStr = $receipt->application_type
                        ? ucfirst(str_replace('_', ' ', $receipt->application_type))
                        : 'General';

                    fputcsv($handle, [
                        $receipt->receipt_number,
                        $dateStr,
                        $receipt->customer?->customer_name ?? 'N/A',
                        $receipt->customer?->company_name ?? '',
                        $appTypeStr,
                        $receipt->application_reference,
                        $receipt->payment_mode ?? '',
                        $receipt->bank_name ?: ($receipt->bankAccount?->bank_name ?? ''),
                        $receipt->reference_number ?? '',
                        number_format((float) $receipt->amount_paid, 2, '.', ''),
                        number_format((float) $receipt->balance_due, 2, '.', ''),
                        $receipt->creator?->name ?? 'System',
                        $receipt->notes ?? '',
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Pending dues across all modules (application_payments), leaving out wizard
     * drafts and rows whose module record no longer exists.
     */
    protected function outstandingReceivables(): float
    {
        // the fee still due plus the GST on it not yet received
        return round((float) $this->collections->applications()->sum('total_pending'), 2);
    }

    /** [application_type => ids] of module records whose number contains the term. */
    protected function applicationIdsMatching(string $term): array
    {
        if (mb_strlen($term) < 2) {
            return [];
        }
        $cols = [
            'lease'         => [\App\Models\LeaseApplication::class, 'application_no'],
            'mining'        => [\App\Models\MiningApplication::class, 'application_no'],
            'environment'   => [\App\Models\EnvironmentProject::class, 'project_code'],
            'ppt'           => [\App\Models\PptApplication::class, 'application_no'],
            'ec'            => [\App\Models\EcCertificate::class, 'ec_ref_no'],
            'ec_compliance' => [\App\Models\EcCompliance::class, 'compliance_no'],
            'dgps'          => [\App\Models\DgpsSurvey::class, 'survey_no'],
            'drone'         => [\App\Models\DroneSurvey::class, 'survey_no'],
        ];
        $out = [];
        foreach ($cols as $type => [$cls, $col]) {
            $ids = $cls::where($col, 'like', "%{$term}%")->pluck('id')->all();
            if ($ids) {
                $out[$type] = $ids;
            }
        }
        return $out;
    }

    /**
     * Construct the base filtered query for PaymentReceipt records.
     */
    protected function buildFilteredQuery(Request $request): Builder
    {
        $query = PaymentReceipt::query()->with(['customer.district', 'creator', 'branch', 'bankAccount']);

        // Date Range: from_date / start_date
        $fromDate = $request->query('from_date', $request->query('start_date'));
        if ($fromDate) {
            $query->whereDate('payment_receipts.transaction_date', '>=', $fromDate);
        }

        // Date Range: to_date / end_date
        $toDate = $request->query('to_date', $request->query('end_date'));
        if ($toDate) {
            $query->whereDate('payment_receipts.transaction_date', '<=', $toDate);
        }

        // Customer Filter
        if ($request->filled('customer_id')) {
            $query->where('payment_receipts.customer_id', $request->customer_id);
        }

        // Application Module Type Filter
        if ($request->filled('application_type')) {
            $query->where('payment_receipts.application_type', $request->application_type);
        }

        // Payment Mode Filter
        if ($request->filled('payment_mode')) {
            $query->where('payment_receipts.payment_mode', $request->payment_mode);
        }

        // Search Query (Receipt No, Cheque/UTR, Bank, Customer details)
        if ($request->filled('q') || $request->filled('search')) {
            $searchTerm = trim($request->input('search', $request->input('q')));
            $appMatches = $this->applicationIdsMatching($searchTerm);
            $query->where(function ($sub) use ($searchTerm, $appMatches) {
                foreach ($appMatches as $type => $ids) {
                    $sub->orWhere(fn ($w) => $w->where('payment_receipts.application_type', $type)->whereIn('payment_receipts.application_id', $ids));
                }
                $sub->orWhere('payment_receipts.receipt_number', 'like', "%{$searchTerm}%")
                    ->orWhere('payment_receipts.reference_number', 'like', "%{$searchTerm}%")
                    ->orWhere('payment_receipts.bank_name', 'like', "%{$searchTerm}%")
                    ->orWhereHas('customer', function ($cq) use ($searchTerm) {
                        $cq->where('customer_name', 'like', "%{$searchTerm}%")
                            ->orWhere('company_name', 'like', "%{$searchTerm}%")
                            ->orWhere('mobile_num', 'like', "%{$searchTerm}%")
                            ->orWhere('mimas_no', 'like', "%{$searchTerm}%")
                            ->orWhere('mimas_number', 'like', "%{$searchTerm}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Every collection in the filter scope: payment receipts plus money paid
     * inside applications (no receipt, see ApplicationCollections).
     * Each entry: amount, date, district, staff, staff_code, module, mode.
     */
    protected function collectionEntries(Request $request): \Illuminate\Support\Collection
    {
        $entries = collect();
        $receipts = $this->buildFilteredQuery($request)->setEagerLoads([])
            ->with(['customer:id,district_id', 'customer.district:id,name', 'creator:id,name,user_code'])
            ->get();
        foreach ($receipts as $r) {
            $entries->push([
                'amount'     => (float) $r->amount_paid,
                'date'       => \Carbon\Carbon::parse($r->transaction_date ?: $r->created_at),
                'district'   => $r->customer?->district?->name ?: 'District not set',
                'staff'      => $r->creator?->name ?: 'Not recorded',
                'staff_code' => $r->creator?->user_code ?: '—',
                'module'     => ApplicationCollections::normalizeType($r->application_type) ?: 'direct',
                'mode'       => $r->payment_mode ?: 'Not recorded',
            ]);
        }

        // Paid inside applications: only when no other payment mode is filtered
        $mode = $request->input('payment_mode');
        if (!$mode || $mode === ApplicationCollections::DIRECT_MODE) {
            $from = $request->query('from_date', $request->query('start_date'));
            $to = $request->query('to_date', $request->query('end_date'));
            $term = mb_strtolower(trim((string) $request->input('search', $request->input('q'))));
            $districts = \App\Models\District::pluck('name', 'id');
            $users = \App\Models\User::get(['id', 'name', 'user_code'])->keyBy('id');
            $apps = $this->collections->directPayments(array_filter([
                'customer_id' => $request->input('customer_id'),
                'type'        => $request->input('application_type'),
            ]));
            foreach ($apps as $a) {
                $d = $a->direct_date;
                if (($from && $d && $d->toDateString() < $from) || ($to && $d && $d->toDateString() > $to)) {
                    continue;
                }
                if ($term !== '' && !str_contains(mb_strtolower($a->ref . ' ' . ($a->customer?->customer_name ?? '') . ' ' . ($a->customer?->company_name ?? '')), $term)) {
                    continue;
                }
                $u = $users->get($a->created_by);
                $entries->push([
                    'amount'     => $a->direct_paid,
                    'date'       => $d ?: now(),
                    'district'   => $districts[$a->district_id] ?? 'District not set',
                    'staff'      => $u?->name ?: 'Not recorded',
                    'staff_code' => $u?->user_code ?: '—',
                    'module'     => $a->type,
                    'mode'       => ApplicationCollections::DIRECT_MODE,
                ]);
            }
        }
        return $entries;
    }

    /** Ranked table rows for one dimension of the entries. */
    private function rankBy(\Illuminate\Support\Collection $entries, callable $key, float $total, callable $row): array
    {
        return $entries->groupBy($key)
            ->map(function ($g, $k) use ($total, $row) {
                $amount = round((float) $g->sum('amount'), 2);
                $count = $g->count();
                return $row($k, $g) + [
                    'amount'     => $amount,
                    'count'      => $count,
                    'share_pct'  => $total > 0 ? round($amount / $total * 100, 1) : 0,
                    'avg_ticket' => $count > 0 ? round($amount / $count, 2) : 0,
                ];
            })
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Analytics for the Collection Analytics section (week trend, year comparison,
     * district / collector / module / payment mode), all from collectionEntries().
     */
    protected function buildAnalyticsData(Request $request): array
    {
        $entries = $this->collectionEntries($request);
        $total = round((float) $entries->sum('amount'), 2);

        // 1. Weekly: 8 consecutive weeks (Mon-Sun) ending with the latest collection in scope
        $latest = $entries->max(fn ($e) => $e['date']->timestamp);
        $endWeek = \Carbon\Carbon::createFromTimestamp($latest ?: now()->timestamp)->startOfWeek(\Carbon\Carbon::MONDAY);
        $startWeek = (clone $endWeek)->subWeeks(7)->startOfDay();
        $weekLabels = $weekAmounts = $weekCounts = $weekTable = [];
        for ($i = 0; $i < 8; $i++) {
            $ws = (clone $startWeek)->addWeeks($i);
            $we = (clone $ws)->addDays(6)->endOfDay();
            $g = $entries->filter(fn ($e) => $e['date']->between($ws, $we));
            $amount = round((float) $g->sum('amount'), 2);
            $count = $g->count();
            $weekLabels[] = $ws->format('d M');
            $weekAmounts[] = $amount;
            $weekCounts[] = $count;
            $weekTable[] = [
                'label'      => 'Week of ' . $ws->format('d M Y'),
                'year'       => (int) $ws->format('o'),
                'week'       => (int) $ws->format('W'),
                'range'      => $ws->format('d M Y') . ' - ' . $we->format('d M Y'),
                'amount'     => $amount,
                'count'      => $count,
                'avg_ticket' => $count > 0 ? round($amount / $count, 2) : 0,
            ];
        }

        // 2. Month by month, this year vs last year
        $currYear = (int) date('Y');
        $prevYear = $currYear - 1;
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $byMonth = $entries->groupBy(fn ($e) => $e['date']->year . '_' . $e['date']->month);
        $currYearAmounts = $prevYearAmounts = $yoyTable = [];
        for ($m = 1; $m <= 12; $m++) {
            $cur = $byMonth->get($currYear . '_' . $m, collect());
            $prev = $byMonth->get($prevYear . '_' . $m, collect());
            $currVal = round((float) $cur->sum('amount'), 2);
            $prevVal = round((float) $prev->sum('amount'), 2);
            $currYearAmounts[] = $currVal;
            $prevYearAmounts[] = $prevVal;
            $diff = round($currVal - $prevVal, 2);
            $yoyTable[] = [
                'month_no'   => $m,
                'month_name' => $monthNames[$m - 1],
                'current'    => $currVal,
                'previous'   => $prevVal,
                'diff'       => $diff,
                'growth_pct' => $prevVal > 0 ? round($diff / $prevVal * 100, 1) : null,
                'curr_count' => $cur->count(),
                'prev_count' => $prev->count(),
            ];
        }

        // 3-6. Ranked breakdowns
        $moduleNamesMap = [
            'lease' => 'Lease Applications', 'mining' => 'Mining Plans', 'environment' => 'Environmental Clearance',
            'ppt' => 'PPT Department', 'dgps' => 'DGPS Surveys', 'drone' => 'Drone Surveys',
            'ec' => 'EC Certificates', 'ec_compliance' => 'EC Compliance', 'direct' => 'General / Retainer',
        ];
        $districtTable = $this->rankBy($entries, fn ($e) => $e['district'], $total, fn ($k) => ['district_name' => $k]);
        $userTable = $this->rankBy($entries, fn ($e) => $e['staff'] . '|' . $e['staff_code'], $total, function ($k) {
            [$name, $code] = explode('|', $k, 2);
            return ['staff_name' => $name, 'staff_code' => $code];
        });
        $moduleTable = $this->rankBy($entries, fn ($e) => $e['module'], $total, fn ($k) => [
            'module_type' => $k,
            'module_name' => $moduleNamesMap[$k] ?? ucfirst(str_replace('_', ' ', $k)),
        ]);
        $modeTable = $this->rankBy($entries, fn ($e) => $e['mode'], $total, fn ($k) => ['mode_name' => $k]);

        $pack = fn (array $rows, string $labelKey) => [
            'labels'  => array_column($rows, $labelKey),
            'amounts' => array_column($rows, 'amount'),
            'counts'  => array_column($rows, 'count'),
            'table'   => $rows,
        ];

        $scope = [];
        $from = $request->query('from_date', $request->query('start_date'));
        $to = $request->query('to_date', $request->query('end_date'));
        if ($from || $to) {
            $scope[] = ($from ? \Carbon\Carbon::parse($from)->format('d M Y') : 'Start') . ' – ' . ($to ? \Carbon\Carbon::parse($to)->format('d M Y') : 'Today');
        }
        if ($request->filled('customer_id') && ($c = Customer::find($request->customer_id))) {
            $scope[] = $c->company_name ?: $c->customer_name;
        }
        if ($request->filled('application_type')) {
            $scope[] = ucfirst(str_replace('_', ' ', $request->application_type));
        }
        if ($request->filled('payment_mode')) {
            $scope[] = $request->payment_mode;
        }
        if ($request->filled('search') || $request->filled('q')) {
            $scope[] = '"' . trim($request->input('search', $request->input('q'))) . '"';
        }

        return [
            'scope' => [
                'filtered' => !empty($scope),
                'label'    => $scope ? implode(' · ', $scope) : 'All collections',
                'total'    => $total,
                'count'    => $entries->count(),
            ],
            'week' => ['labels' => $weekLabels, 'amounts' => $weekAmounts, 'counts' => $weekCounts, 'table' => $weekTable],
            'yoy' => [
                'months'      => $monthNames,
                'curr_year'   => $currYear,
                'prev_year'   => $prevYear,
                'curr_series' => $currYearAmounts,
                'prev_series' => $prevYearAmounts,
                'table'       => $yoyTable,
                'curr_total'  => array_sum($currYearAmounts),
                'prev_total'  => array_sum($prevYearAmounts),
            ],
            'district' => $pack($districtTable, 'district_name'),
            'user'     => $pack($userTable, 'staff_name'),
            'module'   => $pack($moduleTable, 'module_name'),
            'mode'     => $pack($modeTable, 'mode_name'),
        ];
    }
}
