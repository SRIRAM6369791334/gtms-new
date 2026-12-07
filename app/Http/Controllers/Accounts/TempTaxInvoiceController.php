<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\TempTaxInvoice;
use App\Models\TempTaxInvoiceItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TempTaxInvoiceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:temp_bill.view', only: ['print']),
            new Middleware('permission:temp_bill.create', only: ['create', 'store']),
            new Middleware('permission:temp_bill.edit', only: ['edit', 'update']),
            new Middleware('permission:temp_bill.delete', only: ['destroy']),
        ];
    }

    /**
     * Display the creation form for a standalone Temp Tax Invoice.
     */
    public function create(): View
    {
        $bankAccounts = BankAccount::where('is_active', true)->orderByDesc('is_default')->get();
        $defaultBank = $bankAccounts->firstWhere('is_default', true) ?? $bankAccounts->first();

        // Optional helper list for quick typing only; nothing links to customers table.
        $customers = Customer::with('district:id,name')
            ->orderBy('customer_name')
            ->get(['id', 'customer_name', 'company_name', 'mobile_num', 'address', 'area', 'gstin', 'district_id']);

        $defaults = [
            'invoice_no'                 => TempTaxInvoice::nextInvoiceNumber(),
            'invoice_date'               => date('Y-m-d'),
            'gstin'                      => '33AAQFG5164R1ZN',
            'pan'                        => 'AAQFG5164R',
            'consignee_state'            => 'Tamil Nadu',
            'work_authorized_by'         => "Dr.S.Karuppannan,\nManaging Partner,\nGeo Technical Mining Solutions.",
            'work_order_via'             => 'Telephonic Discussion',
            'authorized_signatory_label' => 'Authorized Signatory',
            'gst_rate'                   => '18',
            'bank_account_name'          => $defaultBank?->account_name ?? 'Geo Technical Mining Solutions',
            'bank_account_number'        => $defaultBank?->account_number ?? '107302000001265',
            'bank_name_branch'           => $defaultBank
                ? ($defaultBank->bank_name . ($defaultBank->branch_name ? '/ ' . $defaultBank->branch_name : ''))
                : 'Indian Overseas Bank/ Oddapatti, Dharmapuri',
            'bank_ifsc_code'             => $defaultBank?->ifsc_code ?? 'IOBA0001073',
        ];

        return view('pages.accounts.temp_tax.form', [
            'tempTax'    => null,
            'defaults'        => $defaults,
            'bankAccounts'    => $bankAccounts,
            'customers'       => $customers,
            'submissionToken' => old('submission_token') ?: (string) Str::uuid(),
        ]);
    }

    /**
     * Store a new standalone Temp Tax Invoice.
     * Uses an idempotent submission_token so pressing Browser Back after Save/Print
     * and clicking Save again updates the existing invoice instead of creating a duplicate.
     */
    public function store(Request $request): RedirectResponse
    {
        $token = trim((string) $request->input('submission_token', ''));
        $submittedMap = session('tti_submitted_tokens', []);
        $existingId = ($token !== '' && isset($submittedMap[$token])) ? (int) $submittedMap[$token] : null;
        $existingInvoice = $existingId ? TempTaxInvoice::find($existingId) : null;

        $validated = $this->validatePayload($request, $existingInvoice?->id);

        if ($existingInvoice) {
            DB::transaction(function () use ($validated, $existingInvoice) {
                $existingInvoice->update($this->extractInvoiceData($validated) + [
                    'updated_by' => Auth::id(),
                ]);

                $this->syncItems($existingInvoice, $validated['items']);
                $existingInvoice->recalculateTotals()->save();
            });

            if ($request->input('after_save') === 'print') {
                return redirect()->route('accounts.temp-tax.print', $existingInvoice->id)
                    ->with('success', "Temp Tax Invoice {$existingInvoice->invoice_no} updated.");
            }

            return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-tax'])
                ->with('success', "Temp Tax Invoice {$existingInvoice->invoice_no} updated (no duplicate created).");
        }

        $invoice = DB::transaction(function () use ($validated) {
            $invoice = TempTaxInvoice::create($this->extractInvoiceData($validated) + [
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->syncItems($invoice, $validated['items']);
            $invoice->recalculateTotals()->save();

            return $invoice;
        });

        if ($token !== '') {
            $submittedMap[$token] = $invoice->id;
            if (count($submittedMap) > 25) {
                $submittedMap = array_slice($submittedMap, -25, 25, true);
            }
            session(['tti_submitted_tokens' => $submittedMap]);
        }

        if ($request->input('after_save') === 'print') {
            return redirect()->route('accounts.temp-tax.print', $invoice->id)
                ->with('success', "Temp Tax Invoice {$invoice->invoice_no} generated.");
        }

        return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-tax'])
            ->with('success', "Temp Tax Invoice {$invoice->invoice_no} generated successfully (Standalone — no impact on Ledger or Reports).");
    }

    /**
     * Display the edit form for an existing standalone Temp Tax Invoice.
     */
    public function edit(TempTaxInvoice $tempTax): View
    {
        $tempTax->load('items');
        $bankAccounts = BankAccount::where('is_active', true)->orderByDesc('is_default')->get();
        $customers = Customer::with('district:id,name')
            ->orderBy('customer_name')
            ->get(['id', 'customer_name', 'company_name', 'mobile_num', 'address', 'area', 'gstin', 'district_id']);

        return view('pages.accounts.temp_tax.form', [
            'tempTax'    => $tempTax,
            'defaults'        => [],
            'bankAccounts'    => $bankAccounts,
            'customers'       => $customers,
            'submissionToken' => null,
        ]);
    }

    /**
     * Update an existing standalone Temp Tax Invoice.
     */
    public function update(Request $request, TempTaxInvoice $tempTax): RedirectResponse
    {
        $validated = $this->validatePayload($request, $tempTax->id);

        DB::transaction(function () use ($validated, $tempTax) {
            $tempTax->update($this->extractInvoiceData($validated) + [
                'updated_by' => Auth::id(),
            ]);

            $this->syncItems($tempTax, $validated['items']);
            $tempTax->recalculateTotals()->save();
        });

        if ($request->input('after_save') === 'print') {
            return redirect()->route('accounts.temp-tax.print', $tempTax->id)
                ->with('success', "Temp Tax Invoice {$tempTax->invoice_no} updated.");
        }

        return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-tax'])
            ->with('success', "Temp Tax Invoice {$tempTax->invoice_no} updated successfully.");
    }

    /**
     * Render printable A4 Tax Invoice for the standalone Temp TI.
     */
    public function print(TempTaxInvoice $tempTax): View
    {
        $tempTax->load('items');
        $sealImageUrl = InvoiceSealController::getCustomSealUrl();

        return view('pages.accounts.temp_tax.print', compact('tempTax', 'sealImageUrl'));
    }

    /**
     * Permanently remove a standalone Temp Tax Invoice.
     */
    public function destroy(TempTaxInvoice $tempTax): RedirectResponse
    {
        $invoiceNo = $tempTax->invoice_no;
        $tempTax->delete();

        return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-tax'])
            ->with('success', "Temp Tax Invoice {$invoiceNo} removed.");
    }

    protected function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        // Normalize uppercase identifiers & trim invoice number before validating
        $request->merge([
            'invoice_no'      => $request->filled('invoice_no') ? trim((string) $request->input('invoice_no')) : '',
            'gstin'           => $request->filled('gstin') ? strtoupper(trim((string) $request->input('gstin'))) : null,
            'pan'             => $request->filled('pan') ? strtoupper(trim((string) $request->input('pan'))) : null,
            'consignee_gstin' => $request->filled('consignee_gstin') ? strtoupper(trim((string) $request->input('consignee_gstin'))) : null,
            'bank_ifsc_code'  => $request->filled('bank_ifsc_code') ? strtoupper(trim((string) $request->input('bank_ifsc_code'))) : null,
        ]);

        return $request->validate([
            'invoice_no'                 => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('temp_tax_invoices', 'invoice_no')->ignore($ignoreId),
            ],
            'invoice_date'               => 'required|date',
            'gstin'                      => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'pan'                        => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'consignee_name'             => 'required|string|min:2|max:255',
            'consignee_address'          => 'nullable|string|min:5|max:1000',
            'consignee_district'         => 'nullable|string|min:2|max:120',
            'consignee_state'            => 'nullable|string|min:2|max:120',
            'consignee_gstin'            => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'work_authorized_by'         => 'nullable|string|max:1000',
            'work_order_via'             => 'nullable|string|max:255',
            'contact_person'             => 'nullable|string|min:2|max:255',
            'contact_no'                 => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'subject'                    => 'nullable|string|min:3|max:1000',
            'reference_mineral'          => 'nullable|string|min:2|max:255',
            'reference_details'          => 'nullable|string|min:3|max:3000',
            'reference_staff'            => 'nullable|string|min:2|max:255',
            'authorized_signatory_label' => 'nullable|string|max:255',
            'bank_account_name'          => 'nullable|string|min:2|max:255',
            'bank_account_number'        => ['nullable', 'regex:/^[0-9]{6,25}$/'],
            'bank_name_branch'           => 'nullable|string|min:2|max:255',
            'bank_ifsc_code'             => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'gst_rate'                   => 'required|numeric|min:0|max:100',
            'notes'                      => 'nullable|string|max:2000',
            'items'                      => 'required|array|min:1',
            'items.*.service_title'      => 'nullable|string|max:255',
            'items.*.sac_code'           => ['nullable', 'regex:/^[0-9]{4,8}$/'],
            'items.*.qty'                => 'nullable|numeric|min:0.01|max:99999',
            'items.*.item_ref'           => 'nullable|string|max:255',
            'items.*.description_bullets'=> [
                'required',
                'string',
                'min:3',
                'max:5000',
                function ($attribute, $value, $fail) {
                    $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value) ?: []));
                    if (empty($lines)) {
                        $fail('Enter at least one non-empty description bullet line.');
                    }
                },
            ],
            'items.*.amount'             => 'required|numeric|min:0.01|max:999999999.99',
        ], [
            'invoice_no.required'                  => 'Enter Tax Invoice Number.',
            'invoice_no.min'                       => 'Invoice Number must be at least 3 characters.',
            'invoice_no.unique'                    => 'This Tax Invoice Number already exists.',
            'invoice_date.required'                => 'Select Invoice Date.',
            'gstin.regex'                          => 'Company GSTIN must be valid 15 characters (e.g. 33AAQFG5164R1ZN).',
            'pan.regex'                            => 'Company PAN must be 10 characters (e.g. AAQFG5164R).',
            'consignee_name.required'              => 'Enter Client Name.',
            'consignee_name.min'                   => 'Client Name must be at least 2 characters.',
            'consignee_address.min'                => 'Client Address must be at least 5 characters.',
            'consignee_gstin.regex'                => 'Client GSTIN must be valid 15 characters (e.g. 33ABCDE1234F1Z5).',
            'contact_no.regex'                     => 'Contact No must be a valid 10-digit mobile starting with 6, 7, 8 or 9.',
            'bank_account_number.regex'            => 'Account No. must be 6 to 25 digits only.',
            'bank_ifsc_code.regex'                 => 'IFSC Code must be 11 characters (e.g. IOBA0001073).',
            'gst_rate.required'                    => 'Enter GST Rate (%).',
            'gst_rate.min'                         => 'GST Rate cannot be negative.',
            'gst_rate.max'                         => 'GST Rate cannot exceed 100%.',
            'items.required'                       => 'Add at least one line item.',
            'items.*.sac_code.regex'               => 'SAC Code must be 4 to 8 digits.',
            'items.*.qty.min'                      => 'Qty must be greater than 0.',
            'items.*.description_bullets.required' => 'Enter the work description for every row.',
            'items.*.description_bullets.min'      => 'Description must be at least 3 characters.',
            'items.*.amount.required'              => 'Enter the amount for every row.',
            'items.*.amount.min'                   => 'Amount must be greater than ₹0.00.',
        ]);
    }

    protected function extractInvoiceData(array $validated): array
    {
        return [
            'invoice_no'                 => trim($validated['invoice_no']),
            'invoice_date'               => $validated['invoice_date'],
            'gstin'                      => $validated['gstin'] ?? null,
            'pan'                        => $validated['pan'] ?? null,
            'consignee_name'             => trim($validated['consignee_name']),
            'consignee_address'          => $validated['consignee_address'] ?? null,
            'consignee_district'         => $validated['consignee_district'] ?? null,
            'consignee_state'            => $validated['consignee_state'] ?? null,
            'consignee_gstin'            => $validated['consignee_gstin'] ?? null,
            'work_authorized_by'         => $validated['work_authorized_by'] ?? null,
            'work_order_via'             => $validated['work_order_via'] ?? null,
            'contact_person'             => $validated['contact_person'] ?? null,
            'contact_no'                 => $validated['contact_no'] ?? null,
            'subject'                    => $validated['subject'] ?? null,
            'reference_mineral'          => $validated['reference_mineral'] ?? null,
            'reference_details'          => $validated['reference_details'] ?? null,
            'reference_staff'            => $validated['reference_staff'] ?? null,
            'authorized_signatory_label' => ($validated['authorized_signatory_label'] ?? '') ?: 'Authorized Signatory',
            'bank_account_name'          => $validated['bank_account_name'] ?? null,
            'bank_account_number'        => $validated['bank_account_number'] ?? null,
            'bank_name_branch'           => $validated['bank_name_branch'] ?? null,
            'bank_ifsc_code'             => $validated['bank_ifsc_code'] ?? null,
            'gst_rate'                   => (float) $validated['gst_rate'],
            'notes'                      => $validated['notes'] ?? null,
        ];
    }

    protected function syncItems(TempTaxInvoice $invoice, array $items): void
    {
        $invoice->items()->delete();
        foreach (array_values($items) as $index => $item) {
            TempTaxInvoiceItem::create([
                'temp_tax_invoice_id' => $invoice->id,
                'sort_order'               => $index + 1,
                'service_title'            => $item['service_title'] ?? null,
                'sac_code'                 => $item['sac_code'] ?? null,
                'qty'                      => (isset($item['qty']) && $item['qty'] !== '' && $item['qty'] !== null) ? round((float) $item['qty'], 2) : 1,
                'item_ref'                 => $item['item_ref'] ?? null,
                'description_bullets'      => trim((string) $item['description_bullets']),
                'amount'                   => round((float) $item['amount'], 2),
            ]);
        }
    }
}
