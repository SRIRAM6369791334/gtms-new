<?php

namespace App\Http\Controllers;

use App\Models\Nabet\NabetApplication;
use App\Models\Nabet\NabetBankAccount;
use App\Models\Nabet\NabetInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NabetInvoiceController extends Controller
{
    /**
     * Standalone NABET Invoices Register (/nabet/invoices)
     */
    public function index(Request $request)
    {
        $allInvoices = NabetInvoice::query();
        $kpis = [
            'count'         => (int) (clone $allInvoices)->count(),
            'total_billed'  => (float) (clone $allInvoices)->sum('grand_total'),
            'total_paid'    => (float) (clone $allInvoices)->sum('paid_amount'),
            'total_balance' => (float) (clone $allInvoices)->sum('balance_due'),
            'paid_count'    => (int) (clone $allInvoices)->where('status', 'paid')->count(),
            'unpaid_count'  => (int) (clone $allInvoices)->whereIn('status', ['unpaid', 'partial'])->count(),
        ];

        $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 25, 50], true)
            ? (int) $request->input('per_page', 10)
            : 10;

        $query = NabetInvoice::with(['application', 'items'])->latest();

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('bill_to_name', 'like', "%{$search}%")
                  ->orWhere('bill_to_gstin', 'like', "%{$search}%")
                  ->orWhereHas('application', fn ($aq) => $aq->where('application_no', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->input('type')) {
            if (in_array($type, ['tax_invoice', 'proforma_invoice'], true)) {
                $query->where('invoice_type', $type);
            }
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['unpaid', 'partial', 'paid'], true)) {
                $query->where('status', $status);
            }
        }

        $invoices = $query->paginate($perPage)->withQueryString();

        return view('pages.nabet.invoices.index', [
            'invoices' => $invoices,
            'kpis'     => $kpis,
            'perPage'  => $perPage,
        ]);
    }

    /**
     * Create Standalone NABET Invoice Form (/nabet/invoices/create/{application?})
     */
    public function create(?NabetApplication $application = null)
    {
        $applications = NabetApplication::orderByDesc('id')->get();
        $bankAccounts = NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();
        $nextInvoiceNo = $this->generateNextInvoiceNo('tax_invoice');

        return view('pages.nabet.invoices.create', [
            'applications'        => $applications,
            'bankAccounts'        => $bankAccounts,
            'selectedApplication' => $application,
            'nextInvoiceNo'       => $nextInvoiceNo,
            'invoice'             => null,
        ]);
    }

    /**
     * Edit Existing Standalone NABET Invoice (/nabet/invoices/{invoice}/edit)
     */
    public function edit(NabetInvoice $invoice)
    {
        $invoice->load(['application', 'items', 'bankAccount']);
        $applications = NabetApplication::orderByDesc('id')->get();
        $bankAccounts = NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();

        return view('pages.nabet.invoices.create', [
            'applications'        => $applications,
            'bankAccounts'        => $bankAccounts,
            'selectedApplication' => $invoice->application,
            'nextInvoiceNo'       => $invoice->invoice_no,
            'invoice'             => $invoice,
        ]);
    }

    /**
     * Update Existing Standalone NABET Invoice & Recalculate Line Items
     */
    public function update(Request $request, NabetInvoice $invoice)
    {
        $validated = $this->validateInvoiceRequest($request);

        DB::transaction(function () use ($validated, $request, $invoice) {
            [$subtotal, $preparedItems, $gstRate, $isInterstate, $cgst, $sgst, $igst, $grandTotal, $paid, $balance, $status]
                = $this->computeInvoiceFinancials($validated, $request);

            $invoice->update([
                'nabet_application_id'  => $validated['nabet_application_id'],
                'nabet_bank_account_id' => $validated['nabet_bank_account_id'] ?? null,
                'invoice_type'          => $validated['invoice_type'],
                'invoice_date'          => $validated['invoice_date'],
                'due_date'              => $validated['due_date'] ?? null,
                'bill_to_name'          => trim($validated['bill_to_name']),
                'bill_to_gstin'         => !empty($validated['bill_to_gstin']) ? strtoupper(trim($validated['bill_to_gstin'])) : null,
                'bill_to_address'       => $validated['bill_to_address'] ?? null,
                'subtotal'              => $subtotal,
                'gst_rate'              => $gstRate,
                'is_interstate'         => $isInterstate,
                'cgst_amount'           => $cgst,
                'sgst_amount'           => $sgst,
                'igst_amount'           => $igst,
                'grand_total'           => $grandTotal,
                'paid_amount'           => $paid,
                'balance_due'           => $balance,
                'status'                => $status,
                'payment_mode'          => $validated['payment_mode'] ?? null,
                'transaction_ref'       => $validated['transaction_ref'] ?? null,
                'notes'                 => $validated['notes'] ?? null,
            ]);

            $invoice->items()->delete();
            $invoice->items()->createMany($preparedItems);

            if ($invoice->application) {
                $this->syncApplicationPaymentSummary($invoice->application);
                $invoice->application->activityLogs()->create([
                    'action'       => 'invoice_updated',
                    'title'        => "Invoice {$invoice->invoice_no} Updated",
                    'details'      => 'Total: ₹' . inr((float) $invoice->grand_total) . ' (' . ucfirst($invoice->status) . ')',
                    'performed_by' => Auth::id(),
                ]);
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'status'   => 1,
                'invoice'  => $invoice->fresh('items'),
                'show_url' => route('nabet.invoices.show', $invoice->id),
            ]);
        }

        return redirect()->route('nabet.invoices.show', $invoice->id)
            ->with('success', "NABET Invoice {$invoice->invoice_no} updated successfully.");
    }

    /**
     * Store Standalone NABET Invoice + Line Items
     */
    public function store(Request $request)
    {
        $validated = $this->validateInvoiceRequest($request);

        $invoice = DB::transaction(function () use ($validated, $request) {
            [$subtotal, $preparedItems, $gstRate, $isInterstate, $cgst, $sgst, $igst, $grandTotal, $paid, $balance, $status]
                = $this->computeInvoiceFinancials($validated, $request);

            $inv = NabetInvoice::create([
                'nabet_application_id'  => $validated['nabet_application_id'],
                'nabet_bank_account_id' => $validated['nabet_bank_account_id'] ?? null,
                'invoice_no'            => $this->generateNextInvoiceNo($validated['invoice_type']),
                'invoice_type'          => $validated['invoice_type'],
                'invoice_date'          => $validated['invoice_date'],
                'due_date'              => $validated['due_date'] ?? null,
                'bill_to_name'          => trim($validated['bill_to_name']),
                'bill_to_gstin'         => !empty($validated['bill_to_gstin']) ? strtoupper(trim($validated['bill_to_gstin'])) : null,
                'bill_to_address'       => $validated['bill_to_address'] ?? null,
                'subtotal'              => $subtotal,
                'gst_rate'              => $gstRate,
                'is_interstate'         => $isInterstate,
                'cgst_amount'           => $cgst,
                'sgst_amount'           => $sgst,
                'igst_amount'           => $igst,
                'grand_total'           => $grandTotal,
                'paid_amount'           => $paid,
                'balance_due'           => $balance,
                'status'                => $status,
                'payment_mode'          => $validated['payment_mode'] ?? null,
                'transaction_ref'       => $validated['transaction_ref'] ?? null,
                'notes'                 => $validated['notes'] ?? null,
                'created_by'            => Auth::id(),
            ]);

            $inv->items()->createMany($preparedItems);

            $this->syncApplicationPaymentSummary($inv->application);

            $inv->application->activityLogs()->create([
                'action'       => 'invoice_created',
                'title'        => "Invoice {$inv->invoice_no} Generated",
                'details'      => 'Total: ₹' . inr((float) $inv->grand_total) . ' (' . ucfirst($inv->status) . ')',
                'performed_by' => Auth::id(),
            ]);

            return $inv;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'status'   => 1,
                'invoice'  => $invoice->load('items'),
                'show_url' => route('nabet.invoices.show', $invoice->id),
            ]);
        }

        return redirect()->route('nabet.invoices.show', $invoice->id)
            ->with('success', "NABET Invoice {$invoice->invoice_no} created successfully.");
    }

    /**
     * Interactive Executive NABET Invoice Show View (/nabet/invoices/{invoice})
     */
    public function show(NabetInvoice $invoice)
    {
        $invoice->load(['application', 'items', 'bankAccount']);
        $bankAccounts = NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();

        return view('pages.nabet.invoices.show', [
            'invoice'       => $invoice,
            'bankAccounts'  => $bankAccounts,
            'amountInWords' => $this->indianRupeesInWords((float) $invoice->grand_total),
        ]);
    }

    /**
     * Authentic GTMS A4 Printable NABET Invoice Sheet (/nabet/invoices/{invoice}/print)
     */
    public function print(NabetInvoice $invoice)
    {
        $invoice->load(['application', 'items', 'bankAccount']);
        $bankAccounts = NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();

        return view('pages.nabet.invoices.print', [
            'invoice'       => $invoice,
            'bankAccounts'  => $bankAccounts,
            'amountInWords' => $this->indianRupeesInWords((float) $invoice->grand_total),
        ]);
    }

    /**
     * Add a new Standalone NABET Bank Account
     */
    public function storeBankAccount(Request $request): JsonResponse
    {
        // an account deleted earlier (switched off) with the same number is brought back, not duplicated
        $deleted = NabetBankAccount::where('account_number', trim((string) $request->input('account_number')))
            ->where('is_active', false)->first();
        $validated = $this->validateBankAccountRequest($request, $deleted?->id);

        if ($deleted) {
            if ($request->boolean('is_default')) {
                NabetBankAccount::query()->update(['is_default' => false]);
            }
            $deleted->update([
                'bank_name'    => trim($validated['bank_name']),
                'account_name' => trim($validated['account_name']),
                'ifsc_code'    => strtoupper(trim($validated['ifsc_code'])),
                'branch_name'  => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
                'is_default'   => $request->boolean('is_default') || !NabetBankAccount::where('is_active', true)->exists(),
                'is_active'    => true,
            ]);
            return response()->json(['status' => 1, 'account' => $deleted->fresh()]);
        }

        if ($request->boolean('is_default')) {
            NabetBankAccount::query()->update(['is_default' => false]);
        }

        $account = NabetBankAccount::create([
            'bank_name'      => trim($validated['bank_name']),
            'account_name'   => trim($validated['account_name']),
            'account_number' => trim($validated['account_number']),
            'ifsc_code'      => strtoupper(trim($validated['ifsc_code'])),
            'branch_name'    => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
            'is_default'     => $request->boolean('is_default') || NabetBankAccount::count() === 0,
            'is_active'      => true,
            'created_by'     => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'account' => $account]);
    }

    /**
     * List Standalone NABET Bank Accounts
     */
    public function bankAccountsIndex(): JsonResponse
    {
        $accounts = NabetBankAccount::where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return response()->json(['status' => 1, 'accounts' => $accounts]);
    }

    /**
     * Update an existing Standalone NABET Bank Account
     */
    public function updateBankAccount(Request $request, NabetBankAccount $bankAccount): JsonResponse
    {
        $validated = $this->validateBankAccountRequest($request, $bankAccount->id);

        if ($request->boolean('is_default')) {
            NabetBankAccount::where('id', '!=', $bankAccount->id)->update(['is_default' => false]);
        }

        $bankAccount->update([
            'bank_name'      => trim($validated['bank_name']),
            'account_name'   => trim($validated['account_name']),
            'account_number' => trim($validated['account_number']),
            'ifsc_code'      => strtoupper(trim($validated['ifsc_code'])),
            'branch_name'    => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
            'is_default'     => $request->boolean('is_default') ? true : $bankAccount->is_default,
        ]);

        return response()->json(['status' => 1, 'account' => $bankAccount->fresh()]);
    }

    /**
     * Set Default Standalone NABET Bank Account
     */
    public function setDefaultBankAccount(NabetBankAccount $bankAccount): JsonResponse
    {
        NabetBankAccount::query()->update(['is_default' => false]);
        $bankAccount->update(['is_default' => true]);

        return response()->json(['status' => 1, 'account' => $bankAccount->fresh()]);
    }

    /**
     * Delete a Standalone NABET Bank Account
     */
    public function destroyBankAccount(NabetBankAccount $bankAccount): JsonResponse
    {
        // Only switched off: invoices that already print this account keep printing it
        $wasDefault = $bankAccount->is_default;
        $bankAccount->update(['is_active' => false, 'is_default' => false]);

        if ($wasDefault) {
            $next = NabetBankAccount::where('is_active', true)->orderBy('id')->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return response()->json(['status' => 1, 'message' => 'Bank account removed.']);
    }

    /**
     * Assign/Switch Bank Account on an existing NABET Invoice
     */
    public function assignBankAccount(Request $request, NabetInvoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'nabet_bank_account_id' => 'nullable|integer|exists:nabet_bank_accounts,id',
        ]);

        $invoice->update(['nabet_bank_account_id' => $validated['nabet_bank_account_id'] ?? null]);

        return response()->json(['status' => 1, 'invoice' => $invoice->fresh('bankAccount')]);
    }

    /**
     * Upload Digital Seal & Signature or toggle Blank Space Mode on NABET Invoice
     */
    public function updateSeal(Request $request, NabetInvoice $invoice): JsonResponse
    {
        $request->validate([
            'seal_mode'    => 'required|in:blank,uploaded',
            'seal_image'   => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'seal_caption' => 'nullable|string|max:120',
        ], [
            'seal_caption.max' => 'Line below seal must be 120 characters or less.',
        ]);

        $mode = $request->input('seal_mode');

        if ($request->hasFile('seal_image')) {
            $dirRel = 'uploads/nabet/seals';
            $dirAbs = public_path($dirRel);
            if (!File::isDirectory($dirAbs)) {
                File::makeDirectory($dirAbs, 0755, true);
            }
            if ($invoice->seal_image_path && File::exists(public_path($invoice->seal_image_path))) {
                File::delete(public_path($invoice->seal_image_path));
            }
            $file = $request->file('seal_image');
            $ext = strtolower($file->getClientOriginalExtension());
            $name = 'seal_' . $invoice->id . '_' . time() . '_' . Str::random(4) . '.' . $ext;
            $file->move($dirAbs, $name);
            $invoice->seal_image_path = "{$dirRel}/{$name}";
            $mode = 'uploaded';
        }

        if ($mode === 'uploaded' && !$invoice->seal_image_path) {
            return response()->json(['status' => 0, 'message' => 'Please upload a Seal & Signature image first.'], 422);
        }

        // One-line caption under the seal; only touched when the form sends the field
        if ($request->has('seal_caption')) {
            $caption = trim(preg_replace('/\s+/', ' ', (string) $request->input('seal_caption', '')));
            $invoice->seal_caption = $caption !== '' ? $caption : null;
        }

        $invoice->seal_mode = $mode;
        $invoice->save();

        return response()->json([
            'status'          => 1,
            'seal_mode'       => $invoice->seal_mode,
            'seal_image_url'  => $invoice->seal_image_path ? asset($invoice->seal_image_path) : null,
            'seal_caption'    => $invoice->seal_caption,
        ]);
    }

    /**
     * Remove Uploaded Seal & revert to Blank Space Mode
     */
    public function removeSeal(NabetInvoice $invoice): JsonResponse
    {
        if ($invoice->seal_image_path && File::exists(public_path($invoice->seal_image_path))) {
            File::delete(public_path($invoice->seal_image_path));
        }
        $invoice->update(['seal_mode' => 'blank', 'seal_image_path' => null]);

        return response()->json(['status' => 1, 'seal_mode' => 'blank']);
    }

    /**
     * Record a standalone payment against this NABET Invoice
     */
    public function recordPayment(Request $request, NabetInvoice $invoice): JsonResponse
    {
        if ((float) $invoice->balance_due <= 0 || $invoice->status === 'paid') {
            return response()->json([
                'status'  => 0,
                'message' => 'This invoice is already fully paid.',
            ], 422);
        }

        $validated = $request->validate([
            'amount'          => 'required|numeric|min:0.01',
            'payment_mode'    => 'required|string|max:100',
            'transaction_ref' => 'nullable|string|max:120',
        ]);

        if (round((float) $validated['amount'], 2) > round((float) $invoice->balance_due, 2)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Payment amount cannot exceed current balance due (₹' . inr((float) $invoice->balance_due) . ').',
                'errors'  => ['amount' => ['Payment amount exceeds balance due.']],
            ], 422);
        }

        $newPaid = min((float) $invoice->grand_total, round((float) $invoice->paid_amount + (float) $validated['amount'], 2));
        $newBalance = max(0.0, round((float) $invoice->grand_total - $newPaid, 2));
        $newStatus = $newBalance <= 0 ? 'paid' : 'partial';

        $invoice->update([
            'paid_amount'     => $newPaid,
            'balance_due'     => $newBalance,
            'status'          => $newStatus,
            'payment_mode'    => $validated['payment_mode'],
            'transaction_ref' => $validated['transaction_ref'] ?: $invoice->transaction_ref,
        ]);

        $this->syncApplicationPaymentSummary($invoice->application);

        $invoice->application->activityLogs()->create([
            'action'       => 'invoice_payment',
            'title'        => "Payment Recorded on {$invoice->invoice_no}",
            'details'      => 'Received ₹' . inr((float) $validated['amount']) . " via {$validated['payment_mode']}",
            'performed_by' => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'invoice' => $invoice->fresh()]);
    }

    /**
     * Soft-delete a standalone NABET Invoice
     */
    public function destroy(NabetInvoice $invoice): JsonResponse
    {
        $app = $invoice->application;
        $invoice->delete();
        if ($app) {
            $this->syncApplicationPaymentSummary($app);
        }

        return response()->json(['status' => 1, 'message' => 'NABET Invoice deleted.']);
    }

    private function validateInvoiceRequest(Request $request): array
    {
        return $request->validate([
            'nabet_application_id'  => 'required|integer|exists:nabet_applications,id',
            'nabet_bank_account_id' => 'nullable|integer|exists:nabet_bank_accounts,id',
            'invoice_type'          => 'required|in:tax_invoice,proforma_invoice',
            'invoice_date'          => 'required|date',
            'due_date'              => 'nullable|date|after_or_equal:invoice_date',
            'bill_to_name'          => 'required|string|max:255',
            'bill_to_gstin'         => ['nullable', 'string', 'max:15', 'regex:/^[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}[1-9A-Za-z]{1}Z[0-9A-Za-z]{1}$/'],
            'bill_to_address'       => 'nullable|string|max:1000',
            'gst_rate'              => 'required|numeric|min:0|max:28',
            'is_interstate'         => 'nullable|boolean',
            'paid_amount'           => 'nullable|numeric|min:0|max:999999999',
            'payment_mode'          => 'nullable|string|max:100',
            'transaction_ref'       => 'nullable|string|max:120',
            'notes'                 => 'nullable|string|max:1500',
            'items'                 => 'required|array|min:1',
            'items.*.description'   => 'required|string|max:255',
            'items.*.sac_code'      => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9\-]*$/'],
            'items.*.quantity'      => 'required|numeric|min:0.01|max:999999',
            'items.*.unit_price'    => 'required|numeric|min:0|max:999999999',
        ], [
            'bill_to_gstin.regex'     => 'Client GSTIN must be a valid 15-character format (e.g. 33AAQFG5164R1ZN).',
            'due_date.after_or_equal' => 'Due Date cannot be earlier than the Invoice Date.',
            'items.min'               => 'At least one invoice line item is required.',
        ]);
    }

    private function computeInvoiceFinancials(array $validated, Request $request): array
    {
        $subtotal = 0.0;
        $preparedItems = [];
        foreach ($validated['items'] as $idx => $item) {
            $qty = round((float) $item['quantity'], 2);
            $price = round((float) $item['unit_price'], 2);
            $lineTotal = round($qty * $price, 2);
            $subtotal += $lineTotal;
            $preparedItems[] = [
                'description' => trim($item['description']),
                'sac_code'    => !empty($item['sac_code']) ? strtoupper(trim($item['sac_code'])) : '998349',
                'quantity'    => $qty,
                'unit_price'  => $price,
                'line_total'  => $lineTotal,
                'sort_order'  => $idx + 1,
            ];
        }

        $gstRate = (float) $validated['gst_rate'];
        $isInterstate = $request->boolean('is_interstate');
        $totalTax = round(($subtotal * $gstRate) / 100, 2);
        $cgst = $isInterstate ? 0.0 : round($totalTax / 2, 2);
        $sgst = $isInterstate ? 0.0 : round($totalTax - $cgst, 2);
        $igst = $isInterstate ? $totalTax : 0.0;
        $grandTotal = round($subtotal + $totalTax, 2);

        $paidInput = round((float) ($validated['paid_amount'] ?? 0), 2);
        if ($paidInput > $grandTotal + 0.01) {
            throw ValidationException::withMessages([
                'paid_amount' => ['Paid amount cannot exceed Grand Total (₹' . inr($grandTotal) . ').'],
            ]);
        }

        $paid = min($grandTotal, $paidInput);
        $balance = max(0.0, round($grandTotal - $paid, 2));
        $status = $paid <= 0 ? 'unpaid' : ($balance <= 0 ? 'paid' : 'partial');

        return [$subtotal, $preparedItems, $gstRate, $isInterstate, $cgst, $sgst, $igst, $grandTotal, $paid, $balance, $status];
    }

    private function validateBankAccountRequest(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'bank_name'      => 'required|string|max:150',
            'account_name'   => 'required|string|max:200',
            'account_number' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9]{6,22}$/',
                Rule::unique('nabet_bank_accounts', 'account_number')->ignore($ignoreId),
            ],
            'ifsc_code'      => ['required', 'string', 'size:11', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'branch_name'    => 'nullable|string|max:150',
            'is_default'     => 'nullable|boolean',
        ], [
            'account_number.regex'  => 'Account Number must contain 6 to 22 letters or digits.',
            'account_number.unique' => 'This Account Number already exists in NABET Bank Accounts.',
            'ifsc_code.size'        => 'IFSC Code must be exactly 11 characters (e.g. SBIN0001234).',
            'ifsc_code.regex'       => 'IFSC Code format must match 4 letters, 0, and 6 alphanumeric chars (e.g. SBIN0001234).',
        ]);
    }

    private function generateNextInvoiceNo(string $type): string
    {
        return self::nextInvoiceNumber($type);
    }

    public static function nextInvoiceNumber(string $type): string
    {
        $year = date('Y');
        $prefix = $type === 'proforma_invoice' ? "NABET-PI-{$year}-" : "NABET-INV-{$year}-";
        $latest = NabetInvoice::withTrashed()
            ->where('invoice_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_no');

        $seq = $latest ? ((int) substr($latest, strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function syncApplicationPaymentSummary(NabetApplication $app): void
    {
        $activeInvoices = $app->invoices()->get();
        if ($activeInvoices->isEmpty()) {
            return;
        }
        $total = (float) $activeInvoices->sum('grand_total');
        $paid = (float) $activeInvoices->sum('paid_amount');
        $status = $paid <= 0 ? 'pending' : ($paid >= $total ? 'paid' : 'partial');

        $app->update([
            'applicable_amount' => $total,
            'paid_amount'       => $paid,
            'payment_status'    => $status,
        ]);
    }

    private function indianRupeesInWords(float $amount): string
    {
        $whole = (int) floor(abs($amount));
        $paise = (int) round((abs($amount) - $whole) * 100);

        $words = $this->numberToIndianWords($whole) ?: 'Zero';
        $result = $words . ' Rupees';
        if ($paise > 0) {
            $result .= ' and ' . $this->numberToIndianWords($paise) . ' Paise';
        }
        return $result . ' Only';
    }

    private function numberToIndianWords(int $num): string
    {
        if ($num === 0) {
            return 'Zero';
        }
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $convertTwo = function (int $n) use ($ones, $tens): string {
            if ($n < 20) return $ones[$n];
            return trim($tens[(int) floor($n / 10)] . ' ' . $ones[$n % 10]);
        };

        $parts = [];
        if ($num >= 10000000) {
            $parts[] = $this->numberToIndianWords((int) floor($num / 10000000)) . ' Crore';
            $num %= 10000000;
        }
        if ($num >= 100000) {
            $parts[] = $convertTwo((int) floor($num / 100000)) . ' Lakh';
            $num %= 100000;
        }
        if ($num >= 1000) {
            $parts[] = $convertTwo((int) floor($num / 1000)) . ' Thousand';
            $num %= 1000;
        }
        if ($num >= 100) {
            $parts[] = $ones[(int) floor($num / 100)] . ' Hundred';
            $num %= 100;
        }
        if ($num > 0) {
            $parts[] = $convertTwo($num);
        }
        return trim(implode(' ', $parts));
    }
}
