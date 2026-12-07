<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\TempBill;
use App\Models\TempBillItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Standalone Temp Bills (no GST). Same flow as Temp Proforma Invoices; listed on the
 * Proforma Invoices page under the "Temp Bills" tab.
 */
class TempBillController extends Controller implements HasMiddleware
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

    public function create(): View
    {
        $bankAccounts = $this->bankAccounts();
        $defaultBank = $bankAccounts->firstWhere('is_default', true) ?? $bankAccounts->first();

        $defaults = [
            'bill_no'                    => TempBill::nextBillNumber(),
            'bill_date'                  => date('Y-m-d'),
            'gstin'                      => '33AAQFG5164R1ZN',
            'pan'                        => 'AAQFG5164R',
            'consignee_state'            => 'Tamil Nadu',
            'work_order_via'             => 'Telephonic Discussion',
            'authorized_signatory_label' => 'Authorized Signatory',
            'bank_account_name'          => $defaultBank?->account_name ?? 'Geo Technical Mining Solutions',
            'bank_account_number'        => $defaultBank?->account_number ?? '107302000001265',
            'bank_name_branch'           => $defaultBank
                ? ($defaultBank->bank_name . ($defaultBank->branch_name ? '/ ' . $defaultBank->branch_name : ''))
                : 'Indian Overseas Bank/ Oddapatti, Dharmapuri',
            'bank_ifsc_code'             => $defaultBank?->ifsc_code ?? 'IOBA0001073',
        ];

        return view('pages.accounts.temp_bill.form', [
            'tempBill'        => null,
            'defaults'        => $defaults,
            'bankAccounts'    => $bankAccounts,
            'customers'       => $this->customerHelperList(),
            'submissionToken' => old('submission_token') ?: (string) Str::uuid(),
        ]);
    }

    /**
     * Uses an idempotent submission_token so pressing Browser Back after Save/Print and
     * clicking Save again updates the existing bill instead of creating a duplicate.
     */
    public function store(Request $request): RedirectResponse
    {
        $token = trim((string) $request->input('submission_token', ''));
        $submittedMap = session('tb_submitted_tokens', []);
        $existingId = ($token !== '' && isset($submittedMap[$token])) ? (int) $submittedMap[$token] : null;
        $existingBill = $existingId ? TempBill::find($existingId) : null;

        $validated = $this->validatePayload($request, $existingBill?->id);

        if ($existingBill) {
            $this->saveBill($existingBill, $validated);

            return $this->afterSave($request, $existingBill, "Temp Bill {$existingBill->bill_no} updated (no duplicate created).");
        }

        $bill = new TempBill(['created_by' => Auth::id()]);
        $this->saveBill($bill, $validated);

        if ($token !== '') {
            $submittedMap[$token] = $bill->id;
            if (count($submittedMap) > 25) {
                $submittedMap = array_slice($submittedMap, -25, 25, true);
            }
            session(['tb_submitted_tokens' => $submittedMap]);
        }

        return $this->afterSave($request, $bill, "Temp Bill {$bill->bill_no} generated successfully (Standalone — no impact on Ledger or Reports).");
    }

    public function edit(TempBill $tempBill): View
    {
        $tempBill->load('items');

        return view('pages.accounts.temp_bill.form', [
            'tempBill'        => $tempBill,
            'defaults'        => [],
            'bankAccounts'    => $this->bankAccounts(),
            'customers'       => $this->customerHelperList(),
            'submissionToken' => null,
        ]);
    }

    public function update(Request $request, TempBill $tempBill): RedirectResponse
    {
        $validated = $this->validatePayload($request, $tempBill->id);
        $this->saveBill($tempBill, $validated);

        return $this->afterSave($request, $tempBill, "Temp Bill {$tempBill->bill_no} updated successfully.");
    }

    public function print(TempBill $tempBill): View
    {
        $tempBill->load('items');
        $sealImageUrl = InvoiceSealController::getCustomSealUrl();

        return view('pages.accounts.temp_bill.print', compact('tempBill', 'sealImageUrl'));
    }

    public function destroy(TempBill $tempBill): RedirectResponse
    {
        $billNo = $tempBill->bill_no;
        $tempBill->delete();

        return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-bill'])
            ->with('success', "Temp Bill {$billNo} removed.");
    }

    protected function bankAccounts()
    {
        return BankAccount::where('is_active', true)->orderByDesc('is_default')->get();
    }

    protected function customerHelperList()
    {
        // Optional helper list for quick typing only; nothing links to the customers table.
        return Customer::with('district:id,name')
            ->orderBy('customer_name')
            ->get(['id', 'customer_name', 'company_name', 'mobile_num', 'address', 'area', 'gstin', 'district_id']);
    }

    protected function afterSave(Request $request, TempBill $bill, string $message): RedirectResponse
    {
        if ($request->input('after_save') === 'print') {
            return redirect()->route('accounts.temp-bill.print', $bill->id)->with('success', $message);
        }

        return redirect()->route('accounts.receipts.proforma', ['tab' => 'temp-bill'])->with('success', $message);
    }

    protected function saveBill(TempBill $bill, array $validated): void
    {
        DB::transaction(function () use ($bill, $validated) {
            $bill->fill($this->extractBillData($validated) + ['updated_by' => Auth::id()]);
            $bill->save();

            $bill->items()->delete();
            foreach (array_values($validated['items']) as $index => $item) {
                TempBillItem::create([
                    'temp_bill_id'        => $bill->id,
                    'sort_order'          => $index + 1,
                    'description_bullets' => trim((string) $item['description_bullets']),
                    'amount'              => round((float) $item['amount'], 2),
                ]);
            }

            $bill->recalculateTotals()->save();
        });
    }

    protected function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'bill_no'         => $request->filled('bill_no') ? trim((string) $request->input('bill_no')) : '',
            'gstin'           => $request->filled('gstin') ? strtoupper(trim((string) $request->input('gstin'))) : null,
            'pan'             => $request->filled('pan') ? strtoupper(trim((string) $request->input('pan'))) : null,
            'consignee_gstin' => $request->filled('consignee_gstin') ? strtoupper(trim((string) $request->input('consignee_gstin'))) : null,
            'contact_no'      => $request->filled('contact_no') ? trim((string) $request->input('contact_no')) : null,
            'bank_ifsc_code'  => $request->filled('bank_ifsc_code') ? strtoupper(trim((string) $request->input('bank_ifsc_code'))) : null,
        ]);

        return $request->validate([
            'bill_no'                    => [
                'required', 'string', 'min:3', 'max:100',
                Rule::unique('temp_bills', 'bill_no')->ignore($ignoreId),
            ],
            'bill_date'                  => 'required|date',
            'gstin'                      => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'pan'                        => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'consignee_name'             => 'required|string|min:2|max:255',
            'consignee_address'          => 'nullable|string|min:5|max:1000',
            'consignee_district'         => 'nullable|string|min:2|max:120',
            'consignee_state'            => 'nullable|string|min:2|max:120',
            'consignee_gstin'            => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'work_order_via'             => 'nullable|string|max:255',
            'contact_person'             => 'nullable|string|min:2|max:255',
            // Printed as typed, so "+91 7639 709 919" is allowed
            'contact_no'                 => ['nullable', 'max:100', 'regex:/^\+?[0-9][0-9 \-,\/]{5,}$/'],
            'subject'                    => 'nullable|string|min:3|max:1000',
            'reference_mineral'          => 'nullable|string|min:2|max:255',
            'reference_details'          => 'nullable|string|min:3|max:3000',
            'reference_staff'            => 'nullable|string|min:2|max:255',
            'authorized_signatory_label' => 'nullable|string|max:255',
            'bank_account_name'          => 'nullable|string|min:2|max:255',
            'bank_account_number'        => ['nullable', 'regex:/^[0-9]{6,25}$/'],
            'bank_name_branch'           => 'nullable|string|min:2|max:255',
            'bank_ifsc_code'             => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'notes'                      => 'nullable|string|max:2000',
            'gst_applied'                => 'nullable|boolean',
            'items'                      => 'required|array|min:1',
            'items.*.description_bullets'=> [
                'required', 'string', 'min:3', 'max:5000',
                function ($attribute, $value, $fail) {
                    $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value) ?: []));
                    if (empty($lines)) {
                        $fail('Enter at least one non-empty description bullet line.');
                    }
                },
            ],
            'items.*.amount'             => 'required|numeric|min:0.01|max:999999999.99',
        ], [
            'bill_no.required'                     => 'Enter Bill Number.',
            'bill_no.min'                          => 'Bill Number must be at least 3 characters.',
            'bill_no.unique'                       => 'This Bill Number already exists.',
            'bill_date.required'                   => 'Select Bill Date.',
            'gstin.regex'                          => 'Company GSTIN must be valid 15 characters (e.g. 33AAQFG5164R1ZN).',
            'pan.regex'                            => 'Company PAN must be 10 characters (e.g. AAQFG5164R).',
            'consignee_name.required'              => 'Enter Consignee / Client Name.',
            'consignee_name.min'                   => 'Consignee Name must be at least 2 characters.',
            'consignee_address.min'                => 'Consignee Address must be at least 5 characters.',
            'consignee_gstin.regex'                => 'Consignee GSTIN must be valid 15 characters (e.g. 33ABCDE1234F1Z5).',
            'contact_no.regex'                     => 'Contact No may contain only digits, spaces, + and - (e.g. +91 7639 709 919).',
            'bank_account_number.regex'            => 'Account No. must be 6 to 25 digits only.',
            'bank_ifsc_code.regex'                 => 'IFSC Code must be 11 characters (e.g. IOBA0001073).',
            'items.required'                       => 'Add at least one line item.',
            'items.*.description_bullets.required' => 'Enter the work description for every row.',
            'items.*.description_bullets.min'      => 'Description must be at least 3 characters.',
            'items.*.amount.required'              => 'Enter the amount for every row.',
            'items.*.amount.min'                   => 'Amount must be greater than ₹0.00.',
        ]);
    }

    protected function extractBillData(array $validated): array
    {
        return [
            'bill_no'                    => trim($validated['bill_no']),
            'bill_date'                  => $validated['bill_date'],
            'gstin'                      => $validated['gstin'] ?? null,
            'pan'                        => $validated['pan'] ?? null,
            'consignee_name'             => trim($validated['consignee_name']),
            'consignee_address'          => $validated['consignee_address'] ?? null,
            'consignee_district'         => $validated['consignee_district'] ?? null,
            'consignee_state'            => $validated['consignee_state'] ?? null,
            'consignee_gstin'            => $validated['consignee_gstin'] ?? null,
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
            'notes'                      => $validated['notes'] ?? null,
            // Optional GST tick box (SGST 9% + CGST 9%)
            'gst_applied'                => (bool) ($validated['gst_applied'] ?? false),
            'gst_rate'                   => 18,
        ];
    }
}
