<?php

namespace App\Http\Controllers;

use App\Models\Nabet\NabetApplication;
use App\Models\Nabet\NabetBankAccount;
use App\Models\Nabet\NabetInvoice;
use App\Models\Nabet\NabetInvoiceDocument;
use App\Models\Nabet\NabetPaymentRecord;
use App\Services\ChunkedUploadService;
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
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'rtf', 'ppt', 'pptx',
        'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
        'zip', 'rar', '7z',
        'kml', 'kmz', 't02', 'gpx', 'geojson', 'dwg', 'dxf',
    ];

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

        $query = NabetInvoice::with(['application', 'items', 'documents', 'paymentRecords'])->latest();

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('invoice_title', 'like', "%{$search}%")
                  ->orWhere('bill_to_name', 'like', "%{$search}%")
                  ->orWhere('bill_to_gstin', 'like', "%{$search}%")
                  ->orWhereHas('application', fn ($aq) => $aq->where('application_no', 'like', "%{$search}%"));
            });
        }

        if ($cat = $request->input('category')) {
            if (array_key_exists($cat, NabetInvoice::INVOICE_CATEGORIES)) {
                $query->where('invoice_category', $cat);
            } elseif ($cat === 'standard') {
                $query->whereNull('invoice_category');
            }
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
     * Create Standalone NABET Invoice Wizard (/nabet/invoices/create/{application?})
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
            'bootstrap'           => $this->buildInvoiceBootstrap(null, $application),
        ]);
    }

    /**
     * Edit Existing Standalone NABET Invoice in Wizard (/nabet/invoices/{invoice}/edit)
     */
    public function edit(NabetInvoice $invoice)
    {
        $invoice->load(['application', 'items', 'bankAccount', 'documents', 'paymentRecords']);
        $applications = NabetApplication::orderByDesc('id')->get();
        $bankAccounts = NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();

        return view('pages.nabet.invoices.create', [
            'applications'        => $applications,
            'bankAccounts'        => $bankAccounts,
            'selectedApplication' => $invoice->application,
            'nextInvoiceNo'       => $invoice->invoice_no,
            'invoice'             => $invoice,
            'bootstrap'           => $this->buildInvoiceBootstrap($invoice, $invoice->application),
        ]);
    }

    /**
     * Progressive 4-Step Save for NABET Invoice Wizard (Step 1 Category, Step 3 Payment, Step 4 Preview/Submit)
     */
    public function saveStep(Request $request): JsonResponse
    {
        $step = (int) $request->input('step', 1);
        $invoiceId = $request->input('invoice_id');
        $invoice = $invoiceId ? NabetInvoice::findOrFail($invoiceId) : null;

        if ($step === 1 || !$invoice) {
            $category = (string) $request->input('invoice_category', $invoice?->invoice_category ?: 'annual');
            if (!array_key_exists($category, NabetInvoice::INVOICE_CATEGORIES)) {
                $category = 'annual';
            }

            $validated = $request->validate([
                'invoice_category'      => 'nullable|in:annual,training_program,other',
                'invoice_title'         => 'nullable|string|max:255',
                'nabet_application_id'  => 'nullable|integer|exists:nabet_applications,id',
                'nabet_bank_account_id' => 'nullable|integer|exists:nabet_bank_accounts,id',
                'invoice_type'          => 'nullable|in:tax_invoice,proforma_invoice',
                'invoice_date'          => 'nullable|date',
                'due_date'              => 'nullable|date',
                'bill_to_name'          => 'nullable|string|max:255',
                'bill_to_gstin'         => ['nullable', 'string', 'max:15', 'regex:/^[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}[1-9A-Za-z]{1}Z[0-9A-Za-z]{1}$/'],
                'bill_to_address'       => 'nullable|string|max:1000',
            ], [
                'bill_to_gstin.regex' => 'Client GSTIN must be a valid 15-character format (e.g. 33AAQFG5164R1ZN).',
            ]);

            $appId = !empty($validated['nabet_application_id'])
                ? (int) $validated['nabet_application_id']
                : ($invoice?->nabet_application_id);
            $linkedApp = $appId ? NabetApplication::find($appId) : null;

            $catLabel = NabetInvoice::INVOICE_CATEGORIES[$category];
            $billToName = trim((string) ($validated['bill_to_name'] ?? ''));
            if ($billToName === '') {
                $billToName = trim((string) ($linkedApp?->organization_name ?? '')) ?: $catLabel;
            }

            $invType = $validated['invoice_type'] ?? ($invoice?->invoice_type ?: 'tax_invoice');
            $invDate = $validated['invoice_date'] ?? ($invoice?->invoice_date?->format('Y-m-d') ?: date('Y-m-d'));

            if (!$invoice) {
                $defaultBankId = $validated['nabet_bank_account_id']
                    ?? NabetBankAccount::where('is_active', true)->orderByDesc('is_default')->value('id');

                $invoice = NabetInvoice::create([
                    'nabet_application_id'  => $appId,
                    'nabet_bank_account_id' => $defaultBankId,
                    'invoice_no'            => self::nextInvoiceNumber($invType),
                    'invoice_type'          => $invType,
                    'invoice_category'      => $category,
                    'invoice_title'         => !empty($validated['invoice_title']) ? trim($validated['invoice_title']) : null,
                    'invoice_date'          => $invDate,
                    'due_date'              => $validated['due_date'] ?? null,
                    'bill_to_name'          => $billToName,
                    'bill_to_gstin'         => !empty($validated['bill_to_gstin']) ? strtoupper(trim($validated['bill_to_gstin'])) : null,
                    'bill_to_address'       => $validated['bill_to_address'] ?? $linkedApp?->headquarters_location,
                    'subtotal'              => 0,
                    'gst_rate'              => 0,
                    'grand_total'           => 0,
                    'paid_amount'           => 0,
                    'balance_due'           => 0,
                    'status'                => 'unpaid',
                    'current_step'          => 2,
                    'created_by'            => Auth::id(),
                ]);
            } elseif ($step === 1) {
                $invoice->update([
                    'nabet_application_id'  => $appId,
                    'nabet_bank_account_id' => $validated['nabet_bank_account_id'] ?? $invoice->nabet_bank_account_id,
                    'invoice_type'          => $invType,
                    'invoice_category'      => $category,
                    'invoice_title'         => !empty($validated['invoice_title']) ? trim($validated['invoice_title']) : null,
                    'invoice_date'          => $invDate,
                    'due_date'              => $validated['due_date'] ?? $invoice->due_date,
                    'bill_to_name'          => $billToName,
                    'bill_to_gstin'         => !empty($validated['bill_to_gstin']) ? strtoupper(trim($validated['bill_to_gstin'])) : null,
                    'bill_to_address'       => $validated['bill_to_address'] ?? $invoice->bill_to_address,
                    'current_step'          => max((int) $invoice->current_step, 2),
                ]);
            }
        }

        if ($step === 3) {
            $validated = $request->validate([
                'applicable_amount'                   => 'nullable|numeric|min:0|max:999999999',
                'paid_amount'                         => 'nullable|numeric|min:0|max:999999999',
                'gst_rate'                            => 'nullable|numeric|min:0|max:28',
                'is_interstate'                       => 'nullable|boolean',
                'payment_mode'                        => 'nullable|string|max:100',
                'payment_status'                      => 'required|in:pending,partial,paid',
                'transaction_date'                    => 'nullable|date',
                'transaction_ref'                     => 'nullable|string|max:120',
                'notes'                               => 'nullable|string|max:1500',
                'items'                               => 'nullable|array',
                'items.*.description'                 => 'required_with:items|string|max:255',
                'items.*.sac_code'                    => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9\-]*$/'],
                'items.*.quantity'                    => 'required_with:items|numeric|min:0.01|max:999999',
                'items.*.unit_price'                  => 'required_with:items|numeric|min:0|max:999999999',
                'payment_records'                     => 'nullable|array',
                'payment_records.*.id'                => 'nullable|integer',
                'payment_records.*.applicable_amount' => 'nullable|numeric|min:0|max:999999999',
                'payment_records.*.amount'            => 'nullable|numeric|min:0|max:999999999',
                'payment_records.*.payment_status'    => 'nullable|in:pending,partial,paid',
                'payment_records.*.payment_mode'      => 'nullable|string|max:100',
                'payment_records.*.transaction_date'  => 'nullable|date',
                'payment_records.*.transaction_ref'   => 'nullable|string|max:120',
                'payment_records.*.remarks'           => 'nullable|string|max:1500',
            ]);

            $gstRate = round((float) ($validated['gst_rate'] ?? 0), 2);
            $isInterstate = $request->boolean('is_interstate');
            $rawItems = collect($validated['items'] ?? [])
                ->filter(fn ($it) => trim((string) ($it['description'] ?? '')) !== '')
                ->values();

            $preparedItems = [];
            $subtotal = 0.0;
            $hasManualLineValues = false;

            foreach ($rawItems as $idx => $item) {
                $qty = round((float) $item['quantity'], 2);
                $price = round((float) $item['unit_price'], 2);
                $lineTotal = round($qty * $price, 2);
                if ($price > 0) {
                    $hasManualLineValues = true;
                }
                $subtotal += $lineTotal;
                $preparedItems[] = [
                    'description' => trim((string) $item['description']),
                    'sac_code'    => !empty($item['sac_code']) ? strtoupper(trim((string) $item['sac_code'])) : '998349',
                    'quantity'    => $qty,
                    'unit_price'  => $price,
                    'line_total'  => $lineTotal,
                    'sort_order'  => $idx + 1,
                ];
            }

            $usingCards = $request->has('payment_records');
            $nonEmptyCards = [];
            $cardsAppTotal = 0.0;
            $hasAnyCardApp = false;
            $cardsPaidTotal = 0.0;

            if ($usingCards) {
                foreach (collect($validated['payment_records'] ?? [])->values() as $idx => $card) {
                    $cApp = array_key_exists('applicable_amount', $card) && $card['applicable_amount'] !== null && $card['applicable_amount'] !== ''
                        ? round((float) $card['applicable_amount'], 2)
                        : null;
                    $cPaid = round((float) ($card['amount'] ?? 0), 2);
                    $cStatus = strtolower((string) ($card['payment_status'] ?? 'pending'));
                    if (!in_array($cStatus, ['pending', 'partial', 'paid'], true)) {
                        $cStatus = 'pending';
                    }
                    $cMode = trim((string) ($card['payment_mode'] ?? 'Online Portal / NEFT / RTGS')) ?: 'Online Portal / NEFT / RTGS';
                    $cDate = !empty($card['transaction_date']) ? $card['transaction_date'] : null;
                    $cRef = !empty($card['transaction_ref']) ? trim((string) $card['transaction_ref']) : null;
                    $cRem = !empty($card['remarks']) ? trim((string) $card['remarks']) : null;

                    if ($cApp !== null && $cApp > 0 && $cPaid > $cApp + 0.01) {
                        return response()->json([
                            'status'  => 0,
                            'message' => 'Payment Record #' . ($idx + 1) . ': Amount Paid cannot exceed Applicable Amount.',
                        ], 422);
                    }

                    $hasContent = ($cApp !== null && $cApp > 0) || $cPaid > 0 || $cDate !== null || $cRef !== null || $cRem !== null || $cStatus !== 'pending';
                    if (!$hasContent) {
                        continue;
                    }

                    if ($cApp !== null) {
                        $hasAnyCardApp = true;
                        $cardsAppTotal += $cApp;
                    }
                    $cardsPaidTotal += $cPaid;

                    $nonEmptyCards[] = [
                        'id'                => !empty($card['id']) ? (int) $card['id'] : null,
                        'applicable_amount' => $cApp,
                        'amount'            => $cPaid,
                        'payment_status'    => $cStatus,
                        'payment_mode'      => $cMode,
                        'transaction_date'  => $cDate,
                        'transaction_ref'   => $cRef,
                        'remarks'           => $cRem,
                    ];
                }
            }

            $hasPaymentRecords = $usingCards ? !empty($nonEmptyCards) : $invoice->paymentRecords()->exists();
            $paid = $usingCards
                ? round($cardsPaidTotal, 2)
                : ($hasPaymentRecords
                    ? round((float) $invoice->paymentRecords()->sum('amount'), 2)
                    : round((float) ($validated['paid_amount'] ?? 0), 2));
            $applicable = ($usingCards && $hasAnyCardApp)
                ? round($cardsAppTotal, 2)
                : (isset($validated['applicable_amount']) && $validated['applicable_amount'] !== null
                    ? round((float) $validated['applicable_amount'], 2)
                    : null);

            if ($hasManualLineValues) {
                $totalTax = round(($subtotal * $gstRate) / 100, 2);
                $cgst = $isInterstate ? 0.0 : round($totalTax / 2, 2);
                $sgst = $isInterstate ? 0.0 : round($totalTax - $cgst, 2);
                $igst = $isInterstate ? $totalTax : 0.0;
                $grandTotal = round($subtotal + $totalTax, 2);
            } else {
                $grandTotal = $applicable !== null ? $applicable : $paid;
                if ($gstRate > 0 && $grandTotal > 0) {
                    $subtotal = round($grandTotal / (1 + ($gstRate / 100)), 2);
                    $totalTax = round($grandTotal - $subtotal, 2);
                    $cgst = $isInterstate ? 0.0 : round($totalTax / 2, 2);
                    $sgst = $isInterstate ? 0.0 : round($totalTax - $cgst, 2);
                    $igst = $isInterstate ? $totalTax : 0.0;
                } else {
                    $subtotal = $grandTotal;
                    $cgst = 0.0;
                    $sgst = 0.0;
                    $igst = 0.0;
                }
            }

            if ($grandTotal > 0 && $paid > $grandTotal + 0.01) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Paid amount cannot exceed Grand Total / Applicable Amount.',
                    'errors'  => ['paid_amount' => ['Paid amount cannot exceed Grand Total / Applicable Amount.']],
                ], 422);
            }

            DB::transaction(function () use ($invoice, $usingCards, $nonEmptyCards, $validated, $subtotal, $gstRate, $isInterstate, $cgst, $sgst, $igst, $grandTotal, $paid, $hasManualLineValues, $preparedItems, $hasPaymentRecords) {
                if ($usingCards) {
                    $keptIds = [];
                    foreach ($nonEmptyCards as $row) {
                        $existing = $row['id']
                            ? $invoice->paymentRecords()->where('id', $row['id'])->first()
                            : null;
                        $payload = [
                            'applicable_amount' => $row['applicable_amount'],
                            'amount'            => $row['amount'],
                            'payment_status'    => $row['payment_status'],
                            'payment_mode'      => $row['payment_mode'],
                            'transaction_date'  => $row['transaction_date'],
                            'transaction_ref'   => $row['transaction_ref'],
                            'remarks'           => $row['remarks'],
                        ];
                        if ($existing) {
                            $existing->update($payload);
                            $keptIds[] = $existing->id;
                        } else {
                            $payload['created_by'] = Auth::id();
                            $created = $invoice->paymentRecords()->create($payload);
                            $keptIds[] = $created->id;
                        }
                    }

                    $invoice->paymentRecords()
                        ->when(!empty($keptIds), fn ($q) => $q->whereNotIn('id', $keptIds))
                        ->delete();
                }

                $lastCard = !empty($nonEmptyCards) ? end($nonEmptyCards) : null;
                $derivedStatusRaw = ($usingCards && count($nonEmptyCards) === 1)
                    ? $lastCard['payment_status']
                    : $validated['payment_status'];

                $balanceDue = max(0.0, round($grandTotal - $paid, 2));
                $status = match ($derivedStatusRaw) {
                    'paid'    => 'paid',
                    'partial' => 'partial',
                    default   => 'unpaid',
                };

                $invoice->update([
                    'subtotal'         => $subtotal,
                    'gst_rate'         => $gstRate,
                    'is_interstate'    => $isInterstate,
                    'cgst_amount'      => $cgst,
                    'sgst_amount'      => $sgst,
                    'igst_amount'      => $igst,
                    'grand_total'      => $grandTotal,
                    'paid_amount'      => $paid,
                    'balance_due'      => $balanceDue,
                    'status'           => $status,
                    'payment_mode'     => $usingCards
                        ? ($lastCard['payment_mode'] ?? ($validated['payment_mode'] ?: 'Online Portal / NEFT / RTGS'))
                        : ($hasPaymentRecords ? ($invoice->payment_mode ?: ($validated['payment_mode'] ?: 'Online Portal / NEFT / RTGS')) : ($validated['payment_mode'] ?: 'Online Portal / NEFT / RTGS')),
                    'transaction_ref'  => $usingCards
                        ? ($lastCard['transaction_ref'] ?? null)
                        : ($hasPaymentRecords ? $invoice->transaction_ref : (!empty($validated['transaction_ref']) ? trim($validated['transaction_ref']) : null)),
                    'transaction_date' => $usingCards
                        ? ($lastCard['transaction_date'] ?? null)
                        : ($hasPaymentRecords ? $invoice->transaction_date : ($validated['transaction_date'] ?? null)),
                    'notes'            => $usingCards
                        ? ($lastCard['remarks'] ?? ($validated['notes'] ?? null))
                        : ($validated['notes'] ?? null),
                    'current_step'     => max((int) $invoice->current_step, 4),
                ]);

                if (!empty($preparedItems)) {
                    if (!$hasManualLineValues && count($preparedItems) === 1) {
                        $preparedItems[0]['unit_price'] = $subtotal;
                        $preparedItems[0]['line_total'] = $subtotal;
                    }
                    $invoice->items()->delete();
                    $invoice->items()->createMany($preparedItems);
                } else {
                    $this->syncWizardSummaryLineItem($invoice);
                }
                $this->syncApplicationPaymentSummary($invoice->application);
            });
        }

        if ($step === 4) {
            $request->validate([
                'declaration_accepted' => 'accepted',
            ]);
            $this->syncWizardSummaryLineItem($invoice);
            $invoice->update([
                'declaration_accepted' => true,
                'current_step'         => 4,
            ]);
            $this->syncApplicationPaymentSummary($invoice->application);
        }

        return response()->json([
            'status'          => 1,
            'message'         => 'Saved successfully.',
            'invoice_id'      => $invoice->id,
            'invoice_no'      => $invoice->invoice_no,
            'show_url'        => route('nabet.invoices.show', $invoice->id),
            'edit_url'        => route('nabet.invoices.edit', $invoice->id),
            'payment_records' => $step === 3
                ? $invoice->paymentRecords()->get()->map(fn ($r) => $this->formatInvoicePaymentRecord($r))->values()->all()
                : null,
        ]);
    }

    /**
     * Step 2: Upload Multiple Invoice Documents (supports normal & 50 GB chunked uploads)
     */
    public function uploadDocuments(Request $request, NabetInvoice $invoice, ChunkedUploadService $chunkService): JsonResponse
    {
        $request->validate([
            'document_title'  => 'nullable|string|max:255',
            'files'           => 'required_without:upload_tokens|array|min:1',
            'files.*'         => 'file|max:52428800',
            'upload_tokens'   => 'required_without:files|array|min:1',
            'upload_tokens.*' => 'string|max:120',
        ]);

        $saved = [];
        $baseTitle = trim((string) $request->input('document_title', ''));
        $directFiles = $request->file('files') ?? [];
        $tokens = $request->input('upload_tokens', []);
        $totalCount = count($directFiles) + count($tokens);
        $counter = 0;

        $dirRel = "uploads/nabet/invoices/{$invoice->invoice_no}";
        $dirAbs = public_path($dirRel);
        if (!File::isDirectory($dirAbs)) {
            File::makeDirectory($dirAbs, 0755, true);
        }

        foreach ($directFiles as $uploadedFile) {
            $counter++;
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                return response()->json([
                    'status'  => 0,
                    'message' => "Unsupported file type .{$ext} ({$uploadedFile->getClientOriginalName()}).",
                ], 422);
            }
            $safeBase = Str::slug(pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document';
            $storedName = time() . '_' . Str::random(5) . '_' . $safeBase . '.' . $ext;
            $size = (int) $uploadedFile->getSize();
            $mime = $uploadedFile->getClientMimeType();
            $uploadedFile->move($dirAbs, $storedName);

            $docTitle = $baseTitle !== ''
                ? ($totalCount > 1 ? "{$baseTitle} ({$counter})" : $baseTitle)
                : pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);

            $doc = $invoice->documents()->create([
                'document_title' => $docTitle,
                'file_name'      => $uploadedFile->getClientOriginalName(),
                'file_path'      => "{$dirRel}/{$storedName}",
                'file_size'      => $size,
                'mime_type'      => $mime,
                'uploaded_by'    => Auth::id(),
            ]);
            $saved[] = $this->formatInvoiceDocument($doc);
        }

        foreach ($tokens as $token) {
            $counter++;
            $assembled = $chunkService->assembleFile($token, "nabet/invoices/{$invoice->invoice_no}", null);
            $origName = (string) ($assembled['file_name'] ?? 'document.bin');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                if (!empty($assembled['full_path']) && File::exists($assembled['full_path'])) {
                    File::delete($assembled['full_path']);
                }
                return response()->json([
                    'status'  => 0,
                    'message' => "Unsupported file type .{$ext} ({$origName}).",
                ], 422);
            }
            $docTitle = $baseTitle !== ''
                ? ($totalCount > 1 ? "{$baseTitle} ({$counter})" : $baseTitle)
                : pathinfo($origName, PATHINFO_FILENAME);
            $mime = (!empty($assembled['full_path']) && File::exists($assembled['full_path']))
                ? (mime_content_type($assembled['full_path']) ?: 'application/octet-stream')
                : 'application/octet-stream';

            $doc = $invoice->documents()->create([
                'document_title' => $docTitle,
                'file_name'      => $origName,
                'file_path'      => $assembled['file_path'],
                'file_size'      => (int) ($assembled['file_size'] ?? 0),
                'mime_type'      => $mime,
                'uploaded_by'    => Auth::id(),
            ]);
            $saved[] = $this->formatInvoiceDocument($doc);
        }

        return response()->json(['status' => 1, 'documents' => $saved]);
    }

    public function replaceDocument(Request $request, NabetInvoiceDocument $document): JsonResponse
    {
        $request->validate(['file' => 'required|file|max:52428800']);
        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return response()->json(['status' => 0, 'message' => "Unsupported file type .{$ext}."], 422);
        }

        $oldFullPath = public_path($document->file_path);
        if ($document->file_path && str_starts_with($document->file_path, 'uploads/nabet/invoices/') && File::exists($oldFullPath)) {
            File::delete($oldFullPath);
        }

        $inv = $document->invoice;
        $dirRel = 'uploads/nabet/invoices/' . ($inv ? $inv->invoice_no : 'general');
        $dirAbs = public_path($dirRel);
        if (!File::isDirectory($dirAbs)) {
            File::makeDirectory($dirAbs, 0755, true);
        }
        $safeBase = Str::slug(pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document';
        $storedName = time() . '_' . Str::random(5) . '_' . $safeBase . '.' . $ext;
        $size = (int) $uploadedFile->getSize();
        $mime = $uploadedFile->getClientMimeType();
        $uploadedFile->move($dirAbs, $storedName);

        $document->update([
            'file_name'   => $uploadedFile->getClientOriginalName(),
            'file_path'   => "{$dirRel}/{$storedName}",
            'file_size'   => $size,
            'mime_type'   => $mime,
            'uploaded_by' => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'document' => $this->formatInvoiceDocument($document->fresh())]);
    }

    public function downloadDocument(Request $request, NabetInvoiceDocument $document)
    {
        $fullPath = public_path($document->file_path);
        abort_unless($document->file_path && File::exists($fullPath), 404, 'File not found on server.');

        if ($request->boolean('inline')) {
            return response()->file($fullPath, [
                'Content-Disposition' => 'inline; filename="' . addslashes($document->file_name) . '"',
            ]);
        }

        return response()->download($fullPath, $document->file_name);
    }

    public function destroyDocument(NabetInvoiceDocument $document): JsonResponse
    {
        $fullPath = public_path($document->file_path);
        if ($document->file_path && str_starts_with($document->file_path, 'uploads/nabet/invoices/') && File::exists($fullPath)) {
            File::delete($fullPath);
        }
        $document->delete();

        return response()->json(['status' => 1]);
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

            if ($inv->application) {
                $inv->application->activityLogs()->create([
                    'action'       => 'invoice_created',
                    'title'        => "Invoice {$inv->invoice_no} Generated",
                    'details'      => 'Total: ₹' . inr((float) $inv->grand_total) . ' (' . ucfirst($inv->status) . ')',
                    'performed_by' => Auth::id(),
                ]);
            }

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
        $invoice->load(['application', 'items', 'bankAccount', 'documents', 'paymentRecords']);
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
        $invoice->load(['application', 'items', 'bankAccount', 'documents', 'paymentRecords']);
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

        $record = $invoice->paymentRecords()->create([
            'amount'           => round((float) $validated['amount'], 2),
            'payment_mode'     => trim($validated['payment_mode']),
            'transaction_date' => date('Y-m-d'),
            'transaction_ref'  => !empty($validated['transaction_ref']) ? trim($validated['transaction_ref']) : null,
            'created_by'       => Auth::id(),
        ]);

        $this->recalculateInvoicePayments($invoice);
        $this->syncApplicationPaymentSummary($invoice->application);

        if ($invoice->application) {
            $invoice->application->activityLogs()->create([
                'action'       => 'invoice_payment',
                'title'        => "Payment Recorded on {$invoice->invoice_no}",
                'details'      => 'Received ₹' . inr((float) $validated['amount']) . " via {$validated['payment_mode']}",
                'performed_by' => Auth::id(),
            ]);
        }

        return response()->json(['status' => 1, 'invoice' => $invoice->fresh('paymentRecords'), 'record' => $this->formatInvoicePaymentRecord($record)]);
    }

    /**
     * Step 3 Wizard: Add a Payment Transaction Record to NABET Invoice
     */
    public function storePaymentRecord(Request $request, NabetInvoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'amount'            => 'required|numeric|min:0.01|max:999999999',
            'applicable_amount' => 'nullable|numeric|min:0|max:999999999',
            'payment_mode'      => 'required|string|max:100',
            'transaction_date'  => 'nullable|date',
            'transaction_ref'   => 'nullable|string|max:120',
            'remarks'           => 'nullable|string|max:1000',
        ]);

        if (array_key_exists('applicable_amount', $validated) && $validated['applicable_amount'] !== null) {
            $appTotal = round((float) $validated['applicable_amount'], 2);
            if ($appTotal > 0 && (float) $invoice->grand_total <= 0) {
                $invoice->subtotal = $appTotal;
                $invoice->grand_total = $appTotal;
                $invoice->save();
            }
        }

        $currentPaid = round((float) $invoice->paymentRecords()->sum('amount'), 2);
        $newTotal = round($currentPaid + (float) $validated['amount'], 2);
        $grand = (float) $invoice->grand_total;

        if ($grand > 0 && $newTotal > $grand + 0.01) {
            return response()->json([
                'status'  => 0,
                'message' => 'Total paid (₹' . inr($newTotal) . ') cannot exceed Grand Total (₹' . inr($grand) . ').',
            ], 422);
        }

        $record = $invoice->paymentRecords()->create([
            'applicable_amount' => isset($validated['applicable_amount']) && $validated['applicable_amount'] !== null ? round((float) $validated['applicable_amount'], 2) : null,
            'amount'            => round((float) $validated['amount'], 2),
            'payment_status'    => ($grand > 0 && $newTotal < $grand) ? 'partial' : 'paid',
            'payment_mode'      => trim($validated['payment_mode']),
            'transaction_date'  => $validated['transaction_date'] ?? null,
            'transaction_ref'   => !empty($validated['transaction_ref']) ? trim($validated['transaction_ref']) : null,
            'remarks'           => !empty($validated['remarks']) ? trim($validated['remarks']) : null,
            'created_by'        => Auth::id(),
        ]);

        $summary = $this->recalculateInvoicePayments($invoice);
        $this->syncApplicationPaymentSummary($invoice->application);

        return response()->json([
            'status'  => 1,
            'record'  => $this->formatInvoicePaymentRecord($record),
            'summary' => $summary,
        ]);
    }

    /**
     * Step 3 Wizard: Delete a Payment Transaction Record from NABET Invoice
     */
    public function destroyPaymentRecord(NabetPaymentRecord $payment): JsonResponse
    {
        $invoice = $payment->invoice;
        $payment->delete();

        $summary = $invoice ? $this->recalculateInvoicePayments($invoice) : null;
        if ($invoice) {
            $this->syncApplicationPaymentSummary($invoice->application);
        }

        return response()->json(['status' => 1, 'summary' => $summary]);
    }

    private function recalculateInvoicePayments(NabetInvoice $invoice): array
    {
        $records = $invoice->paymentRecords()->get();
        $totalPaid = round((float) $records->sum('amount'), 2);
        $latest = $records->last();
        $grand = (float) $invoice->grand_total;

        if ($grand > 0) {
            $balance = max(0.0, round($grand - $totalPaid, 2));
            $status = $totalPaid <= 0 ? 'unpaid' : ($balance <= 0 ? 'paid' : 'partial');
        } else {
            $balance = 0.0;
            $status = $totalPaid > 0 ? 'paid' : 'unpaid';
        }

        $invoice->update([
            'paid_amount'      => $totalPaid,
            'balance_due'      => $balance,
            'status'           => $status,
            'payment_mode'     => $latest?->payment_mode ?? $invoice->payment_mode,
            'transaction_date' => $latest?->transaction_date ?? $invoice->transaction_date,
            'transaction_ref'  => $latest?->transaction_ref ?? $invoice->transaction_ref,
        ]);

        return [
            'grand_total'    => $grand,
            'paid_amount'    => $totalPaid,
            'balance_due'    => $balance,
            'payment_status' => $status === 'paid' ? 'paid' : ($status === 'partial' ? 'partial' : 'pending'),
        ];
    }

    private function formatInvoicePaymentRecord(NabetPaymentRecord $r): array
    {
        return [
            'id'                => $r->id,
            'applicable_amount' => $r->applicable_amount !== null ? (float) $r->applicable_amount : null,
            'amount'            => (float) $r->amount,
            'payment_status'    => $r->payment_status ?: 'pending',
            'payment_mode'      => $r->payment_mode ?: 'Online Portal / NEFT / RTGS',
            'transaction_date'  => $r->transaction_date ? $r->transaction_date->format('Y-m-d') : '',
            'date_label'        => $r->transaction_date ? $r->transaction_date->format('d M Y') : '—',
            'transaction_ref'   => $r->transaction_ref ?: '',
            'remarks'           => $r->remarks ?: '',
        ];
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

    private function buildInvoiceBootstrap(?NabetInvoice $invoice, ?NabetApplication $selectedApp): array
    {
        $docs = $invoice
            ? $invoice->documents->map(fn ($d) => $this->formatInvoiceDocument($d))->values()->all()
            : [];

        if ($selectedApp && empty($docs)) {
            $docs = $selectedApp->documents()
                ->where('section', \App\Models\Nabet\NabetDocument::SECTION_INVOICE_DOC)
                ->get()
                ->map(function ($d) {
                    $bytes = (int) ($d->file_size ?? 0);
                    $size = $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
                    return [
                        'id'           => 'appdoc-' . $d->id,
                        'title'        => $d->document_title,
                        'name'         => $d->file_name,
                        'size'         => $size,
                        'date'         => $d->created_at ? $d->created_at->format('d M Y, h:i A') : 'Just now',
                        'view_url'     => route('nabet.api.documents.download', ['document' => $d->id]) . '?inline=1',
                        'download_url' => route('nabet.api.documents.download', ['document' => $d->id]),
                        'readonly'     => true,
                    ];
                })->values()->all();
        }

        $resolvedCategory = ($invoice && array_key_exists((string) $invoice->invoice_category, NabetInvoice::INVOICE_CATEGORIES))
            ? $invoice->invoice_category
            : 'annual';

        return [
            'invoice' => $invoice ? [
                'id'                    => $invoice->id,
                'invoice_no'            => $invoice->invoice_no,
                'invoice_category'      => $resolvedCategory,
                'invoice_title'         => $invoice->invoice_title ?? '',
                'nabet_application_id'  => $invoice->nabet_application_id,
                'nabet_bank_account_id' => $invoice->nabet_bank_account_id,
                'invoice_type'          => $invoice->invoice_type ?: 'tax_invoice',
                'invoice_date'          => $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : date('Y-m-d'),
                'due_date'              => $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '',
                'bill_to_name'          => $invoice->bill_to_name ?? '',
                'bill_to_gstin'         => $invoice->bill_to_gstin ?? '',
                'bill_to_address'       => $invoice->bill_to_address ?? '',
                'applicable_amount'     => $invoice->grand_total > 0 ? $invoice->grand_total : null,
                'gst_rate'              => (float) $invoice->gst_rate,
                'is_interstate'         => (bool) $invoice->is_interstate,
                'items'                 => $invoice->items->map(fn ($it) => [
                    'description' => $it->description,
                    'sac_code'    => $it->sac_code ?: '998349',
                    'quantity'    => (float) $it->quantity,
                    'unit_price'  => (float) $it->unit_price,
                ])->values()->all(),
                'paid_amount'           => $invoice->paid_amount,
                'payment_mode'          => $invoice->payment_mode ?: 'Online Portal / NEFT / RTGS',
                'payment_status'        => $invoice->status === 'paid' ? 'paid' : ($invoice->status === 'partial' ? 'partial' : 'pending'),
                'transaction_ref'       => $invoice->transaction_ref ?? '',
                'transaction_date'      => $invoice->transaction_date ? $invoice->transaction_date->format('Y-m-d') : '',
                'notes'                 => $invoice->notes ?? '',
                'current_step'          => (int) ($invoice->current_step ?: 1),
                'declaration_accepted'  => (bool) $invoice->declaration_accepted,
            ] : ($selectedApp ? [
                'id'                    => null,
                'invoice_category'      => 'annual',
                'invoice_title'         => ($selectedApp->category_name ?: 'NABET Application') . ' (' . $selectedApp->application_no . ')',
                'nabet_application_id'  => $selectedApp->id,
                'bill_to_name'          => $selectedApp->organization_name ?? '',
                'bill_to_address'       => $selectedApp->headquarters_location ?? '',
                'applicable_amount'     => $selectedApp->applicable_amount,
                'gst_rate'              => 0,
                'is_interstate'         => false,
                'items'                 => [],
                'paid_amount'           => $selectedApp->paid_amount,
                'payment_mode'          => $selectedApp->payment_mode ?: 'Online Portal / NEFT / RTGS',
                'payment_status'        => $selectedApp->payment_status ?: 'pending',
                'transaction_ref'       => $selectedApp->transaction_ref ?? '',
                'transaction_date'      => $selectedApp->transaction_date ? $selectedApp->transaction_date->format('Y-m-d') : '',
                'notes'                 => $selectedApp->payment_remarks ?? '',
            ] : null),
            'documents'      => $docs,
            'paymentRecords' => $invoice ? $invoice->paymentRecords->map(fn ($r) => $this->formatInvoicePaymentRecord($r))->values()->all() : [],
            'endpoints'      => [
                'saveStep' => route('nabet.invoices.save-step'),
                'baseUrl'  => url('/nabet/invoices'),
                'index'    => route('nabet.invoices.index'),
            ],
        ];
    }

    private function formatInvoiceDocument(NabetInvoiceDocument $d): array
    {
        $bytes = (int) ($d->file_size ?? 0);
        $size = $bytes >= 1048576
            ? round($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';

        return [
            'id'           => $d->id,
            'title'        => $d->document_title,
            'name'         => $d->file_name,
            'size'         => $size,
            'date'         => $d->created_at ? $d->created_at->format('d M Y, h:i A') : 'Just now',
            'view_url'     => route('nabet.invoices.documents.download', ['document' => $d->id]) . '?inline=1',
            'download_url' => route('nabet.invoices.documents.download', ['document' => $d->id]),
        ];
    }

    private function syncWizardSummaryLineItem(NabetInvoice $invoice): void
    {
        $desc = NabetInvoice::INVOICE_CATEGORIES[$invoice->invoice_category] ?? 'NABET Fee / Remittance';
        if (!empty($invoice->invoice_title)) {
            $desc .= ' — ' . $invoice->invoice_title;
        }
        $amt = round((float) $invoice->subtotal > 0 ? (float) $invoice->subtotal : (float) $invoice->grand_total, 2);

        if ($invoice->items()->count() <= 1) {
            $invoice->items()->delete();
            $invoice->items()->create([
                'description' => $desc,
                'sac_code'    => '998349',
                'quantity'    => 1,
                'unit_price'  => $amt,
                'line_total'  => $amt,
                'sort_order'  => 1,
            ]);
        }
    }

    private function syncApplicationPaymentSummary(?NabetApplication $app): void
    {
        if (!$app) {
            return;
        }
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
