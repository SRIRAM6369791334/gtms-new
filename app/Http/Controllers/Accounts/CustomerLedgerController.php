<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\PaymentReceipt;
use App\Models\Quotation;
use App\Services\ApplicationCollections;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Customer ledger.
 *
 * Billed (debit)  = fee of every submitted, non-free application (its quoted value),
 *                   dated when the application was filed.
 * Received (credit) = payment receipts + money paid inside the application itself
 *                   (paid amount typed in the module's Payment step), see ApplicationCollections.
 * Free (fee waived) applications are listed with ₹0 and their reason. Drafts are left out.
 */
class CustomerLedgerController extends Controller implements HasMiddleware
{
    public function __construct(private ApplicationCollections $collections)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:account.view'),
        ];
    }

    /** Route of the module page for one application (null when it has none). */
    private function applicationUrl(string $type, int $id): ?string
    {
        return match ($type) {
            'lease'         => route('viewapplication', ['id' => $id]),
            'mining'        => route('process', ['id' => $id]),
            'environment'   => route('eviron.show', $id),
            'ppt'           => route('ppt-department.show', $id),
            'ec'            => route('ec-certificate.show', $id),
            'ec_compliance' => route('ec-compliance.show', $id),
            'dgps'          => route('dgps-survey.show', $id),
            'drone'         => route('drone-survey.show', $id),
            default         => null,
        };
    }

    /**
     * Customer directory with Total Billed / Received / Balance per customer.
     */
    public function index(Request $request): View
    {
        $query = Customer::query()->with('district');

        if ($request->filled('q') || $request->filled('search')) {
            $search = trim($request->get('search', $request->get('q')));
            $query->where(function ($sub) use ($search) {
                $sub->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('mobile_num', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mimas_no', 'like', "%{$search}%")
                    ->orWhere('mimas_number', 'like', "%{$search}%");
            });
        }
        if ($request->filled('district_id')) {
            $query->where('district_id', $request->district_id);
        }

        // Totals per customer from the applications (+ receipts not tied to an application)
        $apps = $this->collections->directPaymentsAll();
        $billedBy = $apps->groupBy('customer_id')->map(fn ($g) => $g->sum('total')); // fee + GST
        $directBy = $apps->groupBy('customer_id')->map(fn ($g) => $g->sum('direct_paid'));
        $pendingBy = $apps->groupBy('customer_id')->map(fn ($g) => $g->sum('total_pending')); // fee + GST still due
        $receiptsBy = PaymentReceipt::selectRaw('customer_id, SUM(amount_paid) s')->groupBy('customer_id')->pluck('s', 'customer_id');

        $totalCustomersCount = Customer::count();
        $overallTotalBilled = round((float) $billedBy->sum(), 2);
        $overallTotalReceived = round((float) $receiptsBy->sum() + (float) $directBy->sum(), 2);
        $overallTotalOutstanding = round((float) $pendingBy->sum(), 2);

        $customers = $query->orderBy('customer_name')->paginate(15)->withQueryString();
        $customers->getCollection()->each(function ($c) use ($billedBy, $directBy, $receiptsBy) {
            // attribute names kept for the existing view
            $c->quotations_sum_total_amount = (float) ($billedBy[$c->id] ?? 0);
            $c->payment_receipts_sum_amount_paid = (float) ($receiptsBy[$c->id] ?? 0) + (float) ($directBy[$c->id] ?? 0);
        });

        return view('pages.accounts.ledger.index', compact(
            'customers',
            'totalCustomersCount',
            'overallTotalBilled',
            'overallTotalReceived',
            'overallTotalOutstanding'
        ));
    }

    public function show(Request $request, $customer): View
    {
        $customer = $this->resolveCustomer($customer);
        $customer->load(['district', 'mineral']);
        $data = $this->statement($customer, $request->query('from_date', $request->query('start_date')), $request->query('to_date', $request->query('end_date')));
        $data['applicationDues'] = $this->getCustomerApplicationDues($customer);

        return view('pages.accounts.ledger.show', $data + ['customer' => $customer]);
    }

    public function printStatement(Request $request, $customer): View
    {
        $customer = $this->resolveCustomer($customer);
        $customer->load(['district', 'mineral']);
        $data = $this->statement($customer, $request->query('from_date', $request->query('start_date')), $request->query('to_date', $request->query('end_date')));

        $data['statementRef'] = 'GTMS/SOA/' . date('Y') . '/' . str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT);
        $data['statementDate'] = now()->format('d-M-Y');
        $data['netBalanceInWords'] = Quotation::convertToIndianCurrencyWords(abs((float) $data['netBalance']));
        $data['sealImageUrl'] = InvoiceSealController::getCustomSealUrl();

        return view('pages.accounts.ledger.print', $data + ['customer' => $customer]);
    }

    /**
     * Statement lines (debits, credits, running balance) and totals for a period.
     */
    private function statement(Customer $customer, ?string $fromDate, ?string $toDate): array
    {
        $apps = $this->collections->applications(['customer_id' => $customer->id]);
        $receiptTotals = $this->collections->receiptTotals(['customer_id' => $customer->id]);
        $receipts = PaymentReceipt::where('customer_id', $customer->id)->orderBy('id')->get();

        $inPeriod = function (?Carbon $d) use ($fromDate, $toDate) {
            if (!$d) return true;
            if ($fromDate && $d->toDateString() < $fromDate) return false;
            if ($toDate && $d->toDateString() > $toDate) return false;
            return true;
        };
        $beforePeriod = fn (?Carbon $d) => $fromDate && $d && $d->toDateString() < $fromDate;

        // Installment numbers of each receipt within its application
        $installmentMap = [];
        foreach ($receipts->filter(fn ($r) => $r->application_type && $r->application_id)
                     ->groupBy(fn ($r) => ApplicationCollections::normalizeType($r->application_type) . '_' . $r->application_id) as $group) {
            $i = 1;
            foreach ($group as $r) {
                $installmentMap[$r->id] = ['installment' => $i++, 'total' => $group->count()];
            }
        }

        $lines = collect();
        // Debits: application fees
        foreach ($apps->filter(fn ($a) => $a->value > 0) as $a) {
            $date = Carbon::parse($a->created_at);
            $lines->push([
                'id' => $a->id, 'date' => $date, 'type' => 'charge',
                'type_label' => 'Application Fee', 'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'ref_no' => $a->ref,
                'description' => 'Fee: ' . $a->module . ' ' . $a->ref,
                'module' => $a->module,
                'debit' => (float) $a->value, 'credit' => 0.0,
                'print_url' => null, 'view_url' => $this->applicationUrl($a->type, $a->id),
                'status' => ucfirst((string) $a->payment_status),
            ]);
        }
        // Debits: GST on top of each fee (SGST + CGST at the application's rates)
        foreach ($apps->filter(fn ($a) => $a->gst > 0) as $a) {
            $lines->push([
                'id' => $a->id, 'date' => Carbon::parse($a->created_at), 'type' => 'charge',
                'type_label' => 'GST', 'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'ref_no' => $a->ref,
                'description' => 'GST on fee (SGST ' . \App\Support\ApplicationGst::pct($a->sgst_rate) . '% + CGST '
                    . \App\Support\ApplicationGst::pct($a->cgst_rate) . '%): ' . $a->module . ' ' . $a->ref,
                'module' => $a->module,
                'debit' => (float) $a->gst, 'credit' => 0.0,
                'print_url' => null, 'view_url' => $this->applicationUrl($a->type, $a->id),
                'status' => 'GST',
            ]);
        }
        // Credits: receipts
        foreach ($receipts as $r) {
            $date = Carbon::parse($r->transaction_date ?: $r->created_at);
            $inst = $installmentMap[$r->id] ?? null;
            $desc = 'Payment Receipt: ' . $r->receipt_number
                . ($inst ? " (Installment #{$inst['installment']} of {$inst['total']})" : '')
                . ($r->payment_mode ? ' via ' . $r->payment_mode : '')
                . ($r->reference_number ? ' (Ref: ' . $r->reference_number . ')' : '');
            $appRef = $r->application_reference;
            $moduleLabel = $r->application_type ? ucfirst(str_replace('_', ' ', $r->application_type)) : 'Statutory Payment';
            if ($appRef && $appRef !== 'General / Direct Receipt') {
                $moduleLabel .= " ({$appRef})";
            }
            $lines->push([
                'id' => $r->id, 'date' => $date, 'type' => 'payment',
                'type_label' => 'Payment (Credit)', 'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'ref_no' => $r->receipt_number, 'description' => $desc, 'module' => $moduleLabel,
                'debit' => 0.0, 'credit' => (float) $r->amount_paid,
                'print_url' => route('accounts.receipts.print', $r->id), 'view_url' => route('accounts.receipts.show', $r->id),
                'status' => 'Settled',
                'application_type' => $r->application_type, 'application_id' => $r->application_id, 'application_ref' => $appRef,
                'installment_no' => $inst['installment'] ?? null, 'total_installments' => $inst['total'] ?? null,
            ]);
        }
        // Credits: paid inside the application (no receipt)
        foreach ($apps as $a) {
            $direct = round(max(0.0, $a->paid - (float) ($receiptTotals[$a->type . '_' . $a->id] ?? 0)), 2);
            if ($direct <= 0.004) continue;
            $date = Carbon::parse($a->updated_at);
            $lines->push([
                'id' => $a->id, 'date' => $date, 'type' => 'app_payment',
                'type_label' => 'Paid in application', 'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'ref_no' => $a->ref,
                'description' => 'Paid amount recorded in ' . $a->module . ' ' . $a->ref . ' (no receipt)',
                'module' => $a->module,
                'debit' => 0.0, 'credit' => $direct,
                'print_url' => null, 'view_url' => $this->applicationUrl($a->type, $a->id),
                'status' => 'Recorded',
            ]);
        }

        $openingBalance = round($lines->filter(fn ($l) => $beforePeriod($l['date']))->sum(fn ($l) => $l['debit'] - $l['credit']), 2);
        $period = $lines->filter(fn ($l) => $inPeriod($l['date']))
            // by day; on the same day fees come before the payments against them
            ->sortBy([
                fn ($a, $b) => $a['date']->toDateString() <=> $b['date']->toDateString(),
                fn ($a, $b) => ($a['debit'] > 0 ? 0 : 1) <=> ($b['debit'] > 0 ? 0 : 1),
                fn ($a, $b) => $a['date']->timestamp <=> $b['date']->timestamp,
            ])
            ->values();

        $running = $openingBalance;
        $transactions = $period->map(function ($l) use (&$running) {
            $running = round($running + $l['debit'] - $l['credit'], 2);
            $l['date_sort'] = $l['date']->timestamp;
            $l['running_balance'] = $running;
            return (object) $l;
        });

        $allTimeBilled = round($lines->sum('debit'), 2);
        $allTimeReceived = round($lines->sum('credit'), 2);

        return [
            'transactions'    => $transactions,
            'openingBalance'  => $openingBalance,
            'periodBilled'    => round($period->sum('debit'), 2),
            'periodReceived'  => round($period->sum('credit'), 2),
            'allTimeBilled'   => $allTimeBilled,
            'allTimeReceived' => $allTimeReceived,
            'netBalance'      => $fromDate ? $running : round($allTimeBilled - $allTimeReceived, 2),
            'fromDate'        => $fromDate,
            'toDate'          => $toDate,
        ];
    }

    protected function resolveCustomer($customer): Customer
    {
        if ($customer instanceof Customer) {
            return $customer;
        }

        return Customer::where('slug', $customer)
            ->orWhere('id', $customer)
            ->firstOrFail();
    }

    /**
     * Every submitted application of the customer (Free ones included, drafts left out)
     * with value / paid / pending and its receipt history.
     */
    protected function getCustomerApplicationDues(Customer $customer): array
    {
        $receipts = PaymentReceipt::where('customer_id', $customer->id)
            ->whereNotNull('application_type')->whereNotNull('application_id')
            ->orderBy('id')
            ->get(['id', 'receipt_number', 'amount_paid', 'gst_amount', 'payment_mode', 'transaction_date', 'application_type', 'application_id'])
            ->groupBy(fn ($r) => ApplicationCollections::normalizeType($r->application_type) . '_' . $r->application_id);

        $order = array_flip(array_keys(ApplicationCollections::modules()));

        return $this->collections->applications(['customer_id' => $customer->id])
            ->sortBy(fn ($a) => [$order[$a->type] ?? 99, $a->id])
            ->map(function ($a) use ($receipts) {
                $hist = $receipts->get($a->type . '_' . $a->id, collect());
                $receiptPaid = (float) $hist->sum(fn ($r) => (float) $r->amount_paid - (float) $r->gst_amount); // fee part
                // receipts use the module type names the payment screen expects
                $appType = $a->type === 'ec' ? 'ec_certificate' : $a->type;
                return (object) [
                    'module'              => $a->module,
                    'ref'                 => $a->ref,
                    'fee'                 => $a->value,
                    'sgst_rate'           => $a->sgst_rate,
                    'cgst_rate'           => $a->cgst_rate,
                    'gst'                 => $a->gst,
                    'total'               => $a->total,                      // fee + GST
                    'paid'                => round($a->paid + $a->gst_paid, 2), // fee + GST received
                    'pending'             => $a->total_pending,
                    'status'              => $a->is_free ? 'free' : ($a->total_pending <= 0 ? 'paid' : (($a->paid + $a->gst_paid) > 0 ? 'partial' : 'pending')),
                    'is_free'             => $a->is_free,
                    'waived_amount'       => $a->waived_amount,
                    'waiver_reason'       => $a->waiver_reason,
                    'direct_paid'         => round(max(0.0, $a->paid - $receiptPaid), 2),
                    'app_type'            => $appType,
                    'app_id'              => $a->id,
                    'app_url'             => $this->applicationUrl($a->type, $a->id),
                    'receipts_count'      => $hist->count(),
                    'next_installment_no' => $hist->count() + 1,
                    'receipts_history'    => $hist->map(fn ($r) => [
                        'id'               => $r->id,
                        'receipt_number'   => $r->receipt_number,
                        'amount_paid'      => (float) $r->amount_paid,
                        'payment_mode'     => $r->payment_mode,
                        'transaction_date' => $r->transaction_date ? Carbon::parse($r->transaction_date)->format('d M Y') : '-',
                    ])->values()->toArray(),
                ];
            })
            ->values()
            ->all();
    }
}