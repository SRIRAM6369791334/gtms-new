<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\Customer;
use App\Models\DgpsSurvey;
use App\Models\DocumentField;
use App\Models\DroneSurvey;
use App\Models\DroneDocument;
use App\Models\ChunkedUpload;
use App\Models\MasterProject;
use App\Services\ChunkedUploadService;
use App\Models\Folder;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DroneSurveyController extends Controller
{
    use \App\Http\Controllers\Concerns\WizardStoreHelpers;

    /**
     * Master Index Listing (Dynamic Database Records & KPI Cards)
     */
    public function index(Request $request)
    {
        $query = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->with(['customer.district', 'leaseApplication.district', 'miningApplication', 'documents']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('survey_no', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('lease_application_no', 'like', "%{$search}%")
                  ->orWhere('mining_application_no', 'like', "%{$search}%")
                  ->orWhere('dgps_survey_no', 'like', "%{$search}%")
                  ->orWhere('drone_pilot_name', 'like', "%{$search}%")
                  ->orWhere('drone_model', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%")
                         ->orWhere('mimas_no', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'scheduled') {
                $query->where('survey_status', 'scheduled');
            } elseif ($status === 'acquisition' || $status === 'flying' || $status === 'processing') {
                $query->whereIn('survey_status', ['flying', 'data_acquisition', 'processing', 'data_processing']);
            } elseif ($status === 'deliverables_ready') {
                $query->where('survey_status', 'deliverables_ready');
            } elseif ($status === 'completed' || $status === 'uploaded') {
                $query->whereIn('survey_status', ['completed', 'gtms_uploaded']);
            } elseif ($status === 'draft') {
                $query->where('survey_status', 'draft');
            }
        }

        $surveys = $query->latest()->get();

        // a wizard draft is not a survey request yet
        $totalRequests          = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->where('survey_status', '!=', 'draft')->count();
        $dataAcquisitionCount   = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->whereIn('survey_status', ['scheduled', 'flying', 'data_acquisition', 'processing', 'data_processing'])->count();
        $deliverablesReadyCount = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->where('survey_status', 'deliverables_ready')->count();
        $gtmsUploadedCount      = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->whereIn('survey_status', ['completed', 'gtms_uploaded'])->count();

        return view('pages.drone_survey.index', compact(
            'surveys',
            'totalRequests',
            'dataAcquisitionCount',
            'deliverablesReadyCount',
            'gtmsUploadedCount'
        ));
    }

    public function show(int $id)
    {
        $survey = \App\Support\BranchRead::query(DroneSurvey::class, 'drone.view')->with([
            'customer.district', 'leaseApplication.district', 'miningApplication', 'dgpsSurvey',
            'handlers', 'payments', 'documents', 'creator', 'waivedByUser', 'flights', 'extractions', 'dumpedMinerals',
        ])->findOrFail($id);
        if ($survey->isDraft() && \App\Http\Middleware\DraftAccess::canResume('drone')) {
            return redirect()->route('drone-survey.step', ['step' => 1, 'resume' => $survey->id]);
        }
        if (!$survey->isDraft() && DroneSurvey::whereKey($survey->id)->exists()) {
            $this->ensureDocumentSlots($survey);
        }
        $survey->load('documents');
        $docGroups = $this->documentGroups($survey);
        $canEditDocs = !$survey->isDraft() && \App\Models\Scopes\BranchScope::matchesBranch($survey, Auth::user())
            && Auth::user()->canAny(['drone.edit', 'drone.create']);

        return view('pages.drone_survey.show', compact('survey', 'docGroups', 'canEditDocs'));
    }

    /* ------------------------------------------------------------------
     |  WIZARD (DB draft — Lease / Mining / EC / DGPS parity)
     |  1 Survey Request · 2 Data Acquisition · 3 Processing & Upload
     |  4 Handling Team · 5 Payment · 6 Review & Submit
     |  The survey is saved as a draft (survey_status "draft") from Step 1.
     |  The Step 3 checklist comes from the document master (module "drone").
     * ------------------------------------------------------------------ */

    public const WIZARD_STEPS = 6;
    private const MODULE_CODE = 'drone';

    private function wizardSurvey(Request $request): ?DroneSurvey
    {
        if ($request->boolean('new')) {
            session()->forget(['drone_wizard', 'drone_wizard_id']);
        }
        if ($request->filled('resume')) {
            $s = DroneSurvey::find((int) $request->input('resume'));
            if ($s) {
                \App\Services\ApplicationEditAccess::guardIntake('drone', $s, $s ? route('drone-survey.show', $s->id) : url()->previous());
                session(['drone_wizard_id' => $s->id]);
                return $s;
            }
        }
        $id = session('drone_wizard_id');
        $s = $id ? DroneSurvey::find($id) : null;
        \App\Services\ApplicationEditAccess::guardIntake('drone', $s, $s ? route('drone-survey.show', $s->id) : url()->previous());
        return $s;
    }

    /** A completed survey is locked: staff go back to the dossier, only a Super Admin may edit. */
    private function guardCompleted(?DroneSurvey $s): void
    {
        if ($s) {
            \App\Support\CompletedEdit::guard($s->isCompleted(), route('drone-survey.show', $s->id));
        }
    }

    private function masterFolders()
    {
        $moduleId = DB::table('modules')->where('code', self::MODULE_CODE)->value('id');
        return Folder::where('module_id', $moduleId)->where('status', 1)->orderBy('sort_order')->orderBy('id')->get();
    }

    private static function folderIdByName(string $name): ?int
    {
        return Folder::activeFor(self::MODULE_CODE)->where('name', $name)->value('id')
            ?: Folder::activeFor(self::MODULE_CODE)->orderBy('sort_order')->orderBy('id')->value('id');
    }

    /** One checklist row for every active master document field (existing rows are kept). */
    private function ensureDocumentSlots(DroneSurvey $s): void
    {
        foreach ($this->masterFolders() as $folder) {
            $fields = DocumentField::where('folder_id', $folder->id)->where('status', 1)->orderBy('sort_order')->get();
            foreach ($fields as $field) {
                $exists = DroneDocument::where('drone_survey_id', $s->id)
                    ->where(function ($q) use ($field, $folder) {
                        $q->where('document_field_id', $field->id)
                          ->orWhere(fn ($q2) => $q2->whereNull('document_field_id')->where('folder_id', $folder->id)->where('document_name', $field->name));
                    })->exists();
                if (!$exists) {
                    DroneDocument::create([
                        'drone_survey_id'   => $s->id,
                        'folder_id'         => $folder->id,
                        'document_field_id' => $field->id,
                        'document_name'     => $field->name,
                        'is_mandatory'      => (bool) $field->required,
                        'is_custom'         => false,
                        'status'            => 'pending',
                    ]);
                }
            }
        }
    }

    private function docPayload(DroneDocument $d): array
    {
        $has = $d->hasFile();
        $size = $has ? (int) ($d->file_size ?: @filesize(DroneDocument::absolutePathFor($d->file_path))) : 0;
        $name = $d->file_name ?: ($d->file_path ? basename($d->file_path) : null);
        return [
            'id'        => $d->id,
            'name'      => $d->document_name,
            'mandatory' => (bool) $d->is_mandatory,
            'custom'    => (bool) $d->is_custom,
            'uploaded'  => $has,
            'file_name' => $has ? $name : null,
            'file_url'  => $has ? $d->publicUrl() : null,
            'file_size' => $has ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
            'ext'       => $has ? strtolower(pathinfo((string) $name, PATHINFO_EXTENSION)) : null,
        ];
    }

    private function documentGroups(DroneSurvey $s): array
    {
        $order = DocumentField::whereIn('id', DroneDocument::where('drone_survey_id', $s->id)->whereNotNull('document_field_id')->pluck('document_field_id'))
            ->pluck('sort_order', 'id');
        $all = DroneDocument::where('drone_survey_id', $s->id)->get();
        $groups = [];
        foreach ($this->masterFolders() as $folder) {
            $rows = $all->where('folder_id', $folder->id)
                ->sortBy(fn ($d) => [$d->is_custom ? 1 : 0, $order[$d->document_field_id] ?? 999, $d->id])->values();
            $groups[] = ['folder' => $folder, 'docs' => $rows->map(fn ($d) => $this->docPayload($d))->all()];
        }
        $known = collect($groups)->pluck('folder.id')->all();
        $orphans = $all->reject(fn ($d) => in_array($d->folder_id, $known));
        if ($orphans->isNotEmpty()) {
            $groups[] = ['folder' => (object) ['id' => 0, 'name' => 'Other Documents'], 'docs' => $orphans->values()->map(fn ($d) => $this->docPayload($d))->all()];
        }
        return $groups;
    }

    private function missingMandatory(DroneSurvey $s): array
    {
        return DroneDocument::where('drone_survey_id', $s->id)->where('is_mandatory', true)->get()
            ->reject(fn ($d) => $d->hasFile())->pluck('document_name')->values()->all();
    }

    public function wizard(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS, 404);
        $survey = $request->attributes->get('correctionRecord') ?? $this->wizardSurvey($request);
        if (!$survey && $step > 1) {
            return redirect()->route('drone-survey.step', 1);
        }
        $survey?->load(['customer', 'leaseApplication', 'miningApplication', 'dgpsSurvey', 'environmentProject', 'ecCertificate']);

        $data = compact('step', 'survey');
        if ($step === 1) {
            $data['customers'] = Customer::orderBy('customer_name')
                ->get(['id', 'customer_name', 'company_name', 'mimas_no', 'mobile_num', 'email', 'address']);
            $data['leaseApps'] = LeaseApplication::with(['district:id,name', 'landParcels.district:id,name'])
                ->whereNotNull('customer_id')->orderBy('application_no')
                ->get(['id', 'application_no', 'customer_id', 'area_extent_ha', 'village', 'taluk', 'district_id']);
            $data['miningApps'] = MiningApplication::with('district:id,name')->whereNotNull('customer_id')->orderBy('application_no')
                ->get(['id', 'application_no', 'customer_id', 'lease_application_id', 'area_extent_ha', 'village', 'taluk', 'district_id']);
            $data['dgpsSurveys'] = DgpsSurvey::where('survey_status', '!=', 'draft')->whereNotNull('customer_id')->orderBy('survey_no')
                ->get(['id', 'survey_no', 'customer_id', 'lease_application_id', 'mining_application_id', 'lease_area_ha', 'surveyed_area_ha', 'location']);
            $data['envProjects'] = \App\Models\EnvironmentProject::with('miningApplication:id,area_extent_ha,village,taluk', 'leaseApplication:id,area_extent_ha,village,taluk', 'district:id,name')
                ->where('project_code', 'not like', 'ENV-DRAFT-%')->whereNotNull('customer_id')
                ->orderBy('project_code')
                ->get(['id', 'project_code', 'project_name', 'customer_id', 'district_id', 'location', 'lease_application_id', 'mining_application_id']);
            $data['ecCertificates'] = \App\Models\EcCertificate::where('status', '!=', 'draft')->orderBy('ec_ref_no')
                ->get(['id', 'ec_ref_no', 'environment_project_id', 'customer_id']);
            $data['preCustomer'] = (!$survey && $request->filled('customer_id')) ? (int) $request->input('customer_id') : null;
        }
        if ($step === 2 || $step === 6) {
            $rows = $survey->flights->map(fn ($f) => [
                'flight_date' => $f->flight_date?->toDateString(), 'drone_pilot_name' => $f->drone_pilot_name,
                'pilot_rpc_no' => $f->pilot_rpc_no, 'drone_uin_no' => $f->drone_uin_no, 'drone_model' => $f->drone_model,
                'altitude_meters' => $f->altitude_meters, 'gsd_cm_px' => $f->gsd_cm_px,
            ])->all();
            if (!$rows) {
                $rows = [[
                    'flight_date' => $survey->flight_date?->toDateString(), 'drone_pilot_name' => $survey->drone_pilot_name,
                    'pilot_rpc_no' => $survey->pilot_rpc_no, 'drone_uin_no' => $survey->drone_uin_no, 'drone_model' => $survey->drone_model,
                    'altitude_meters' => $survey->altitude_meters, 'gsd_cm_px' => $survey->gsd_cm_px,
                ]];
            }
            $data['flightRows'] = $rows;
        }
        if ($step === 3 || $step === 6) {
            $data['extractionRows'] = $survey->extractions->toArray();
            $data['dumpedRows'] = $survey->dumpedMinerals->toArray();
            if (!$request->attributes->has('correctionRecord')) $this->ensureDocumentSlots($survey);
            $data['docGroups'] = $this->documentGroups($survey);
            $data['missing'] = $this->missingMandatory($survey);
        }
        if ($step === 4 || $step === 6) {
            $data['handlers'] = ApplicationHandler::where('application_type', 'drone')->where('application_id', $survey->id)->orderBy('sort_order')->get();
        }

        return view('pages.drone_survey.wizard', $data);
    }

    private function manualSurveyNumber(Request $request): string
    {
        $number = $request->validate([
            'survey_no' => ['required', 'string', 'max:50', 'not_regex:/[[:cntrl:]]/', 'unique:drone_surveys,survey_no'],
        ], [
            'survey_no.unique' => 'This Drone Unique ID is already in use. Enter a different ID.',
            'survey_no.not_regex' => 'Enter the Drone Unique ID on one line.',
        ], ['survey_no' => 'Drone Unique ID']);

        return $number['survey_no'];
    }

    private function createDroneDraft(array $attributes): DroneSurvey
    {
        try {
            return DroneSurvey::create($attributes);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Another branch may have saved the same ID after validation.
            if (!str_contains($e->getMessage(), 'survey_no')) {
                throw $e;
            }
            throw \Illuminate\Validation\ValidationException::withMessages([
                'survey_no' => 'This Drone Unique ID is already in use. Enter a different ID.',
            ]);
        }
    }

    public function saveStep(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS - 1, 404);
        $survey = $this->wizardSurvey($request);
        if (!$survey && $step > 1) {
            return redirect()->route('drone-survey.step', 1)->with('error', 'Start with the survey request.');
        }
        $exit = $request->boolean('exit');

        // Check the ID before creating a customer. Existing surveys keep their original ID.
        $surveyNo = $step === 1 && !$survey ? $this->manualSurveyNumber($request) : null;

        // Step 1 "New customer": create the customer from the typed details (customer_id is then set)
        if ($step === 1) {
            \App\Support\NewCustomerFromRequest::apply($request);
        }

        $rules = match ($step) {
            1 => [
                'customer_id'           => 'required|integer|exists:customers,id',
                'lease_application_id'  => 'nullable|integer|exists:lease_applications,id',
                'lease_application_no'  => 'nullable|string|max:100',
                'mining_application_id' => 'nullable|integer|exists:mining_applications,id',
                'mining_application_no' => 'nullable|string|max:100',
                'dgps_survey_id'        => 'nullable|integer|exists:dgps_surveys,id',
                'dgps_survey_no'        => 'nullable|string|max:100',
                'environment_project_id' => 'nullable|integer|exists:environment_projects,id',
                'ec_certificate_id'     => 'nullable|integer|exists:ec_certificates,id',
                'lease_area'            => ['nullable', 'string', 'max:50', 'regex:/^\d+(\.\d+){0,2}$/'],
                'location'              => 'required|string|max:255',
            ],
            2 => [
                'flights'                    => ($exit ? 'nullable' : 'required') . '|array|max:50',
                'flights.*.flight_date'      => ($exit ? 'nullable' : 'required') . '|date',
                'flights.*.drone_pilot_name' => ($exit ? 'nullable' : 'required') . '|string|max:255',
                'flights.*.pilot_rpc_no'     => 'nullable|string|max:100',
                'flights.*.drone_uin_no'     => 'nullable|string|max:100',
                'flights.*.drone_model'      => 'nullable|string|max:255',
                'flights.*.altitude_meters'  => 'nullable|numeric|min:0|max:999999',
                'flights.*.gsd_cm_px'        => 'nullable|numeric|min:0|max:9999',
            ],
            3 => [
                'extractions'                    => 'nullable|array|max:50',
                'extractions.*.mineral_name'     => 'required_with:extractions.*.volume_cbm,extractions.*.bulk_density|nullable|string|max:255',
                'extractions.*.volume_cbm'       => 'required_with:extractions.*.mineral_name,extractions.*.bulk_density|nullable|numeric|min:0|max:99999999999',
                'extractions.*.bulk_density'     => 'nullable|numeric|min:0|max:99999',
                'dumped'                    => 'nullable|array|max:50',
                'dumped.*.mineral_name'     => 'required_with:dumped.*.volume_cbm,dumped.*.bulk_density|nullable|string|max:255',
                'dumped.*.volume_cbm'       => 'required_with:dumped.*.mineral_name,dumped.*.bulk_density|nullable|numeric|min:0|max:99999999999',
                'dumped.*.bulk_density'     => 'nullable|numeric|min:0|max:99999',
            ],
            4 => [
                'handlers'               => 'nullable|array',
                'handlers.*.person_name' => 'nullable|string|max:255',
                'handlers.*.role'        => 'nullable|required_with:handlers.*.person_name|string|max:255',
                'handlers.*.notes'       => 'nullable|string|max:500',
            ],
            5 => [
                'product_value'  => 'nullable|numeric|min:0',
                'paid_amount'    => 'nullable|numeric|min:0',
                'payment_status' => 'nullable|in:pending,partial,paid,free',
                'waiver_reason'  => 'required_if:payment_status,free|nullable|string|min:5|max:1000',
                'payment_notes'  => 'nullable|string|max:1000',
                'payment_remark' => 'nullable|string|max:1000',
            ],
            default => [],
        };
        $data = $request->validate($rules, [
            'customer_id.required'          => 'Select the customer (type the Customer Unique ID).',
            'location.required'             => 'Enter the survey location (village / taluk).',
            'lease_area.regex'              => 'Enter the area as a number (e.g. 3.85) or Ha.Are.Sq.m (e.g. 2.45.50).',
            'extractions.*.mineral_name.required_with' => 'Enter the mineral name.',
            'extractions.*.volume_cbm.required_with'   => 'Enter the extracted volume in m³.',
            'extractions.*.volume_cbm.numeric'         => 'Extracted volume must be a number.',
            'extractions.*.bulk_density.numeric'       => 'Bulk density must be a number.',
            'dumped.*.mineral_name.required_with' => 'Enter the mineral name.',
            'dumped.*.volume_cbm.required_with'   => 'Enter the dumped volume in m³.',
            'dumped.*.volume_cbm.numeric'         => 'Dumped volume must be a number.',
            'dumped.*.bulk_density.numeric'       => 'Bulk density must be a number.',
            'flights.required'                    => 'Add at least one flight.',
            'flights.*.flight_date.required'      => 'Enter the drone flight date.',
            'flights.*.drone_pilot_name.required' => 'Enter the drone pilot name.',
            'handlers.*.role.required_with' => 'Enter the role for this person.',
            'waiver_reason.required_if'     => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'             => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'           => 'Remark may not be longer than 1000 characters.',
        ]);

        // Links must belong to the chosen customer; typed manual references are saved when no system record matches.
        if ($step === 1) {
            $errs = [];
            $cid = (int) $data['customer_id'];
            $specs = [
                'lease_application_id'  => ['lease_application_no', LeaseApplication::class, 'application_no', 'This lease belongs to another customer.'],
                'mining_application_id' => ['mining_application_no', MiningApplication::class, 'application_no', 'This mining plan belongs to another customer.'],
                'dgps_survey_id'        => ['dgps_survey_no', DgpsSurvey::class, 'survey_no', 'This DGPS survey belongs to another customer.'],
            ];
            foreach ($specs as $idKey => [$noKey, $model, $col, $msg]) {
                if ($request->has($noKey)) {
                    $typed = trim((string) ($data[$noKey] ?? ''));
                    if ($typed === '') {
                        $data[$idKey] = null;
                        $data[$noKey] = null;
                        continue;
                    }
                    $own = $model::where('customer_id', $cid)
                        ->whereRaw("UPPER({$col}) = ?", [strtoupper($typed)])
                        ->first(['id']);
                    if ($own) {
                        $data[$idKey] = $own->id;
                        $data[$noKey] = null;
                    } elseif ($model::whereRaw("UPPER({$col}) = ?", [strtoupper($typed)])->where('customer_id', '!=', $cid)->exists()) {
                        $errs[$noKey] = $msg;
                    } else {
                        $data[$idKey] = null;
                        $data[$noKey] = $typed;
                    }
                } elseif (!empty($data[$idKey]) && (int) $model::whereKey($data[$idKey])->value('customer_id') !== $cid) {
                    $errs[$idKey] = $msg;
                }
            }
            // EC project / issued EC certificate (chosen from the lists)
            $proj = !empty($data['environment_project_id']) ? \App\Models\EnvironmentProject::find($data['environment_project_id']) : null;
            if ($proj && (int) $proj->customer_id !== $cid) {
                $errs['environment_project_id'] = 'This EC project belongs to another customer.';
            }
            if (!empty($data['ec_certificate_id'])) {
                $ec = \App\Models\EcCertificate::find($data['ec_certificate_id']);
                if ($ec->isDraft()) {
                    $errs['ec_certificate_id'] = 'This EC certificate is not issued yet.';
                } elseif ($proj && (int) $ec->environment_project_id !== (int) $proj->id) {
                    $errs['ec_certificate_id'] = 'This EC certificate belongs to another project.';
                } elseif (!$proj && $ec->customer_id && (int) $ec->customer_id !== $cid) {
                    $errs['ec_certificate_id'] = 'This EC certificate belongs to another customer.';
                }
            }
            if ($errs) {
                return back()->withErrors($errs)->withInput();
            }
        }

        if ($step === 3 && !$exit) {
            $this->ensureDocumentSlots($survey);
            if ($missing = $this->missingMandatory($survey)) {
                return back()->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.'])->withInput();
            }
        }

        $opt = fn ($k) => ($data[$k] ?? '') !== '' && $data[$k] !== null ? (is_string($data[$k]) ? trim($data[$k]) : $data[$k]) : null;

        DB::transaction(function () use ($step, $data, $request, $opt, &$survey, $surveyNo) {
            if ($step === 1) {
                $attrs = [
                    'customer_id'           => (int) $data['customer_id'],
                    'lease_application_id'  => $data['lease_application_id'] ?? null,
                    'lease_application_no'  => $data['lease_application_no'] ?? null,
                    'mining_application_id' => $data['mining_application_id'] ?? null,
                    'mining_application_no' => $data['mining_application_no'] ?? null,
                    'dgps_survey_id'        => $data['dgps_survey_id'] ?? null,
                    'dgps_survey_no'        => $data['dgps_survey_no'] ?? null,
                    'environment_project_id' => $data['environment_project_id'] ?? null,
                    'ec_certificate_id'     => $data['ec_certificate_id'] ?? null,
                    'lease_area'            => $opt('lease_area'),
                    'location'              => trim($data['location']),
                ];
                // Linked DGPS survey: join the same master pipeline / Common ID
                if (!empty($data['dgps_survey_id']) && ($dg = DgpsSurvey::find($data['dgps_survey_id'])) && $dg->master_project_id) {
                    $attrs['master_project_id'] = $dg->master_project_id;
                    $attrs['common_id'] = $dg->common_id;
                }
                if ($survey) {
                    $survey->update($attrs);
                } else {
                    $survey = $this->createDroneDraft($attrs + [
                        'survey_no'      => $surveyNo,
                        'survey_status'  => 'draft',
                        'product_value'  => 0,
                        'paid_amount'    => 0,
                        'pending_amount' => 0,
                        'payment_status' => 'pending',
                        'branch_id'      => Auth::user()?->branch_id,
                        'created_by'     => Auth::id(),
                    ]);
                    $this->logSurvey($survey, 'draft_saved', "Drone survey draft {$survey->survey_no} started.");
                }
                session(['drone_wizard_id' => $survey->id]);
                $this->ensureDocumentSlots($survey);
            } elseif ($step === 2) {
                $keys = ['flight_date', 'drone_pilot_name', 'pilot_rpc_no', 'drone_uin_no', 'drone_model', 'altitude_meters', 'gsd_cm_px'];
                $rows = [];
                foreach (array_values((array) ($data['flights'] ?? [])) as $f) {
                    $row = [];
                    foreach ($keys as $k) {
                        $v = $f[$k] ?? null;
                        $v = is_string($v) ? trim($v) : $v;
                        $row[$k] = $v === '' ? null : $v;
                    }
                    if (count(array_filter($row, fn ($x) => $x !== null)) > 0) {
                        $rows[] = $row;   // a completely empty row is ignored
                    }
                }
                $first = $rows[0] ?? array_fill_keys($keys, null);
                // The survey keeps the first flight in its own columns: lists, search and reports keep working
                $survey->update($first);
                \App\Models\DroneFlight::where('drone_survey_id', $survey->id)->delete();
                foreach ($rows as $i => $row) {
                    \App\Models\DroneFlight::create($row + ['drone_survey_id' => $survey->id, 'sort_order' => $i]);
                }
            } elseif ($step === 3) {
                foreach (['extractions' => 'extracted', 'dumped' => 'dumped'] as $field => $type) {
                    if (!array_key_exists($field, $data)) {
                        continue;
                    }
                    $rows = [];
                    foreach ($data[$field] ?? [] as $index => $row) {
                        if (!isset($row['volume_cbm'])) {
                            continue;
                        }
                        $volume = round((float) $row['volume_cbm'], 3);
                        $density = isset($row['bulk_density']) ? round((float) $row['bulk_density'], 4) : null;
                        $weight = $density === null ? null : round($volume * $density, 3);
                        if ($weight >= 1e13) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "$field.$index.volume_cbm" => 'Calculated weight must be below 10 trillion MT.',
                            ]);
                        }
                        $rows[] = [
                            'material_type' => $type,
                            'mineral_name' => trim($row['mineral_name']),
                            'volume_cbm' => $volume,
                            'bulk_density' => $density,
                            'volume_mt' => $weight,
                            'sort_order' => count($rows),
                        ];
                    }
                    $relation = $field === 'extractions' ? $survey->extractions() : $survey->dumpedMinerals();
                    $relation->delete();
                    $relation->createMany($rows);
                    if ($field === 'extractions') {
                        $survey->update(['extracted_volume_cbm' => $rows ? round(array_sum(array_column($rows, 'volume_cbm')), 2) : null]);
                    }
                }
            } elseif ($step === 4) {
                ApplicationHandler::where('application_type', 'drone')->where('application_id', $survey->id)->delete();
                $order = 1;
                foreach ((array) ($data['handlers'] ?? []) as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'drone',
                        'application_id'   => $survey->id,
                        'handlerable_type' => DroneSurvey::class,
                        'handlerable_id'   => $survey->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            } elseif ($step === 5) {
                [$pv, $pa, $pe, $status, $waiverCols] = $this->surveyPaymentFields($request, $survey);
                if ($status !== 'free') {
                    \App\Support\PaymentConsistency::assert($request->input('payment_status') ?: null, $pv, $pa);
                }
                $wasFree = $survey->isFree();
                $note = $status === 'free' ? null : $opt('payment_notes');
                $survey->update(['product_value' => $pv, 'paid_amount' => $pa, 'pending_amount' => $pe, 'payment_status' => $status, 'payment_remark' => (trim((string) ($data['payment_remark'] ?? '')) ?: null), 'payment_notes' => $note] + $waiverCols);
                ApplicationPayment::updateOrCreate(
                    ['application_type' => 'drone', 'application_id' => $survey->id],
                    [
                        'payable_type'   => DroneSurvey::class,
                        'payable_id'     => $survey->id,
                        'product_value'  => $pv,
                        'paid_amount'    => $pa,
                        'pending_amount' => $pe,
                        'payment_status' => $status,
                        'notes'          => $status === 'free' ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '') : $note,
                    ]
                );
                if ($status === 'free' && !$wasFree) {
                    $this->logSurvey($survey, 'fee_waived', 'Fee waived (Free). Quoted value ₹' . inr((float) $waiverCols['waived_amount']) . '. Reason: ' . $waiverCols['waiver_reason']);
                } elseif ($wasFree && $status !== 'free') {
                    $this->logSurvey($survey, 'fee_waiver_removed', "Fee waiver removed; payment status is now {$status}.");
                }
            }
        });

        if ($exit) {
            session()->forget('drone_wizard_id');
            return redirect()->route('drone-survey.index')
                ->with('success', "Drone survey {$survey->survey_no} saved as a draft. Use Resume to continue it later.");
        }
        $targetStep = (int) $request->input('target_step', $step + 1);
        $nextStep = ($targetStep > $step && $targetStep <= self::WIZARD_STEPS) ? $targetStep : ($step + 1);
        return redirect()->route('drone-survey.step', ['step' => $nextStep, 'resume' => $survey->id]);
    }

    /** [value, paid, pending, status, waiverColumns] — "Free" parity with the other modules. */
    private function surveyPaymentFields(Request $request, ?DroneSurvey $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('drone', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
        }
        if ($status === 'free') {
            $wasFree = $existing && $existing->isFree();
            return [0.0, 0.0, 0.0, 'free', [
                'waived_amount' => (float) $request->input('product_value', 0),
                'waiver_reason' => trim((string) $request->input('waiver_reason')),
                'waived_by'     => ($wasFree && $existing->waived_by) ? $existing->waived_by : Auth::id(),
                'waived_at'     => ($wasFree && $existing->waived_at) ? $existing->waived_at : now(),
            ]];
        }
        $value = (float) $request->input('product_value', 0);
        $paid = (float) $request->input('paid_amount', 0);
        $pending = max(0, $value - $paid);
        $status = $status ?: ($paid <= 0 ? 'pending' : ($pending <= 0 ? 'paid' : 'partial'));
        return [$value, $paid, $pending, $status, ['waived_amount' => null, 'waiver_reason' => null, 'waived_by' => null, 'waived_at' => null]];
    }

    /**
     * Keep the 7-stage master pipeline in step with this survey (no-op when the
     * survey is not part of a master project). Never blocks the module action.
     */
    private function syncPipeline(DroneSurvey $s, string $to): void
    {
        if (!$s->master_project_id) {
            return;
        }
        try {
            app(\App\Services\MasterPipelineService::class)->syncModuleMove($s->master_project_id, $to, $s, Auth::user());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Master pipeline sync failed (drone -> {$to}): " . $e->getMessage());
        }
    }

    private function logSurvey(DroneSurvey $s, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => DroneSurvey::class,
            'loggable_id'   => $s->id,
            'user_id'       => Auth::id(),
            'action'        => $action,
            'description'   => $description,
            'created_at'    => now(),
        ]);
    }

    /**
     * Step 6: submit (draft -> deliverables_ready). A submitted survey just saves.
     */
    public function store(Request $request)
    {
        $survey = $this->wizardSurvey($request);
        if (!$survey) {
            return redirect()->route('drone-survey.step', 1)->with('error', 'Start with the survey request.');
        }
        if (!$survey->customer_id || !$survey->location) {
            return redirect()->route('drone-survey.step', ['step' => 1, 'resume' => $survey->id])->with('error', 'Complete the survey request before submitting.');
        }
        if (!$survey->flight_date || !$survey->drone_pilot_name) {
            return redirect()->route('drone-survey.step', ['step' => 2, 'resume' => $survey->id])->with('error', 'Enter the flight date and pilot before submitting.');
        }
        $this->ensureDocumentSlots($survey);
        if ($missing = $this->missingMandatory($survey)) {
            return redirect()->route('drone-survey.step', ['step' => 3, 'resume' => $survey->id])
                ->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.']);
        }

        $wasDraft = $survey->isDraft();
        if (\App\Support\CompletedEdit::isOverride($survey->isCompleted())) {
            \App\Support\CompletedEdit::audit($survey, "Drone survey {$survey->survey_no}");
        }
        if ($wasDraft) {
            $survey->update(['survey_status' => 'deliverables_ready']);
            // Link the drone stage; the pipeline is closed only when every stage is finished
            // (a DGPS survey or compliance filing may still be open), via "Forward" on the timeline.
            $this->syncPipeline($survey, 'survey_drone');
        }
        $this->logSurvey($survey, $wasDraft ? 'submitted' : 'updated', $wasDraft
            ? "Drone survey {$survey->survey_no} submitted."
            : "Drone survey {$survey->survey_no} updated from the wizard.");
        session()->forget(['drone_wizard', 'drone_wizard_id']);

        return redirect()->route('drone-survey.show', $survey->id)
            ->with('success', "Drone Survey {$survey->survey_no} " . ($wasDraft ? 'saved.' : 'updated.'));
    }

    /**
     * DGPS -> Drone (Lease -> Mining parity): one drone survey per DGPS survey;
     * creates a draft with the DGPS links and opens the wizard to complete it.
     */
    public function moveFromDgps(Request $request, int $id)
    {
        $dgps = DgpsSurvey::with(['documents'])->findOrFail($id);
        $wantsJson = $request->ajax() || $request->wantsJson();

        $existing = DroneSurvey::where('dgps_survey_id', $dgps->id)->latest('id')->first();
        if ($existing) {
            $url = $existing->isDraft()
                ? route('drone-survey.step', ['step' => 1, 'resume' => $existing->id])
                : route('drone-survey.show', $existing->id);
            $msg = "This DGPS survey is already linked to Drone Survey {$existing->survey_no}.";
            return $wantsJson
                ? response()->json(['status' => 1, 'already_moved' => true, 'message' => $msg, 'redirect' => $url])
                : redirect($url)->with('info', $msg);
        }
        if ($dgps->isDraft()) {
            $msg = 'Finish and submit the DGPS survey before moving it to Drone Survey.';
            return $wantsJson ? response()->json(['status' => 0, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $missingDocs = $dgps->missingMandatoryDocuments();
        if ($missingDocs->isNotEmpty()) {
            $msg = 'Cannot move to Drone Survey: ' . $missingDocs->count() . ' mandatory DGPS document(s) are missing (' . $missingDocs->pluck('document_name')->take(3)->implode(', ') . '). Please upload all mandatory documents first.';
            return $wantsJson ? response()->json(['status' => 0, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $surveyNo = $this->manualSurveyNumber($request);
        $drone = DB::transaction(function () use ($dgps, $surveyNo) {
            $drone = $this->createDroneDraft([
                'survey_no'             => $surveyNo,
                'customer_id'           => $dgps->customer_id,
                'lease_application_id'  => $dgps->lease_application_id,
                'mining_application_id' => $dgps->mining_application_id,
                'dgps_survey_id'        => $dgps->id,
                'environment_project_id' => $dgps->environment_project_id,
                'ec_certificate_id'     => $dgps->ec_certificate_id,
                'lease_area'            => $dgps->surveyed_area_ha ?: $dgps->lease_area_ha,
                'location'              => $dgps->location,
                'survey_status'         => 'draft',
                'product_value'         => 0,
                'paid_amount'           => 0,
                'pending_amount'        => 0,
                'payment_status'        => 'pending',
                'common_id'             => $dgps->common_id,
                'master_project_id'     => $dgps->master_project_id,
                'branch_id'             => $dgps->branch_id ?? Auth::user()?->branch_id,
                'created_by'            => Auth::id(),
            ]);
            // Master pipeline: link the drone survey and move the active stage to Drone
            $this->syncPipeline($drone, 'survey_drone');

            // Handing over to Drone closes the DGPS stage (same as a lease moving to mining)
            if ($dgps->survey_status !== 'completed') {
                $dgps->update(['survey_status' => 'completed']);
            }

            // Boundary KML / CAD from DGPS are useful for flight planning
            $dir = $drone->uploadDir();
            foreach ($dgps->documents->whereNotNull('file_path') as $d) {
                if (!$d->hasFile()) continue;
                $ext = strtolower(pathinfo((string) $d->file_path, PATHINFO_EXTENSION));
                if (!in_array($ext, ['kml', 'kmz', 'dwg', 'dxf', 'csv', 'xlsx'], true)) continue;
                File::ensureDirectoryExists(public_path($dir), 0755, true);
                $fn = basename($d->file_path);
                @copy(\App\Models\DgpsDocument::absolutePathFor($d->file_path), public_path($dir . '/' . $fn));
                DroneDocument::create([
                    'drone_survey_id' => $drone->id,
                    'folder_id'       => self::folderIdByName('Flight Logs'),
                    'document_name'   => 'DGPS: ' . $d->document_name,
                    'is_custom'       => true,
                    'file_name'       => $d->file_name ?: $fn,
                    'file_path'       => $dir . '/' . $fn,
                    'file_size'       => @filesize(public_path($dir . '/' . $fn)) ?: null,
                    'status'          => 'uploaded',
                ]);
            }
            $this->logSurvey($drone, 'moved_from_dgps', "Drone survey draft {$drone->survey_no} created from DGPS survey {$dgps->survey_no}.");
            return $drone;
        });

        $url = route('drone-survey.step', ['step' => 1, 'resume' => $drone->id]);
        $msg = "Drone survey draft {$drone->survey_no} created from {$dgps->survey_no}. Complete the details to continue.";
        return $wantsJson
            ? response()->json(['status' => 1, 'message' => $msg, 'survey_no' => $drone->survey_no, 'redirect' => $url])
            : redirect($url)->with('success', $msg);
    }

    /**
     * Upload a checklist document (direct file or chunked upload token).
     * Saved under public/uploads/drone/{survey no}.
     */
    public function uploadDocument(Request $request)
    {
        $allowed = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z',
            'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'dwg', 'dxf', 'shp', 'las', 'laz', 'ply', 'obj', 'mtl', 'fbx', 'glb', 'gltf', 'xyz',
            'mp4', 'mov', 'bin', 'log', 'srt',
        ];
        $request->validate([
            'doc_id'       => 'required|integer|exists:drone_documents,id',
            'upload_token' => 'nullable|string|max:100',
            'file'         => 'required_without:upload_token|nullable|file|max:52428800',
        ]);
        $doc = DroneDocument::with('droneSurvey')->findOrFail($request->input('doc_id'));
        $survey = $doc->droneSurvey;
        abort_unless($survey, 404);
        $this->guardCompleted($survey);

        $dir = $survey->uploadDir();
        File::ensureDirectoryExists(public_path($dir), 0755, true);

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'drone', $survey->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $relPath = $dir . '/' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($relPath))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $upload->update(['target_module' => 'drone', 'reference_id' => $survey->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($dir), $name);
            $relPath = $dir . '/' . $name;
        }

        if ($doc->file_path && $doc->file_path !== $relPath) {
            DroneDocument::deleteStoredFile($doc->file_path);
        }
        $doc->update([
            'file_name'   => substr($origName, 0, 255),
            'file_path'   => $relPath,
            'file_size'   => @filesize(public_path($relPath)) ?: null,
            'status'      => 'uploaded',
            'uploaded_by' => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' uploaded.", 'doc' => $this->docPayload($doc->fresh())]);
    }

    public function removeDocument(Request $request)
    {
        $request->validate(['doc_id' => 'required|integer|exists:drone_documents,id']);
        $doc = DroneDocument::with('droneSurvey')->findOrFail($request->input('doc_id'));
        $this->guardCompleted($doc->droneSurvey);
        DroneDocument::deleteStoredFile($doc->file_path);
        if ($doc->is_custom || !$doc->document_field_id) {
            $doc->delete();
            return response()->json(['status' => 1, 'success' => true, 'message' => 'Document removed.', 'removed' => true]);
        }
        $doc->update(['file_name' => null, 'file_path' => null, 'file_size' => null, 'status' => 'pending', 'uploaded_by' => null]);
        return response()->json(['status' => 1, 'success' => true, 'message' => 'File removed.', 'doc' => $this->docPayload($doc->fresh())]);
    }

    public function setDocumentRequirement(Request $request)
    {
        $data = $request->validate([
            'doc_id'       => 'required|integer|exists:drone_documents,id',
            'is_mandatory' => 'required|boolean',
        ]);
        $doc = DroneDocument::with('droneSurvey')->findOrFail($data['doc_id']);
        $this->guardCompleted($doc->droneSurvey);
        $doc->update(['is_mandatory' => (bool) $data['is_mandatory']]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'mandatory.' : 'optional.'), 'doc' => $this->docPayload($doc)]);
    }

    /**
     * Mark a Drone Survey as Completed once all Mandatory deliverables (and at least one file) are uploaded.
     */
    public function markComplete(Request $request, int $id)
    {
        $survey = DroneSurvey::with('documents')->findOrFail($id);
        $wantsJson = $request->ajax() || $request->wantsJson();

        if ($survey->isDraft()) {
            $msg = 'Finish and submit the Drone Survey wizard before marking it completed.';
            return $wantsJson ? response()->json(['status' => 0, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        if (in_array($survey->survey_status, ['completed', 'report_signed', 'verified'], true)) {
            $msg = "Drone Survey {$survey->survey_no} is already completed.";
            return $wantsJson ? response()->json(['status' => 1, 'message' => $msg]) : back()->with('info', $msg);
        }

        $this->ensureDocumentSlots($survey);
        $survey->load('documents');

        if ($missing = $this->missingMandatory($survey)) {
            $msg = 'Upload mandatory deliverable(s) first (or mark them Optional): ' . implode(', ', $missing) . '.';
            return $wantsJson ? response()->json(['status' => 0, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $hasUploaded = $survey->documents->contains(fn ($d) => $d->hasFile());
        if (!$hasUploaded) {
            $msg = 'Upload at least one deliverable file before marking the survey completed.';
            return $wantsJson ? response()->json(['status' => 0, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $survey->update(['survey_status' => 'completed']);
        $this->syncPipeline($survey, 'survey_drone');
        $this->logSurvey($survey, 'completed', "Drone survey {$survey->survey_no} deliverables completed and locked.");

        $msg = "Drone Survey {$survey->survey_no} marked as Completed! Deliverables are now locked.";
        return $wantsJson
            ? response()->json(['status' => 1, 'message' => $msg, 'redirect' => route('drone-survey.show', $survey->id)])
            : redirect()->route('drone-survey.show', $survey->id)->with('success', $msg);
    }

    public function addCustomDocument(Request $request)
    {
        $folderIds = $this->masterFolders()->pluck('id')->all();
        $data = $request->validate([
            'survey_id'     => 'required|integer|exists:drone_surveys,id',
            'folder_id'     => ['required', 'integer', \Illuminate\Validation\Rule::in($folderIds)],
            'document_name' => 'required|string|min:2|max:255',
            'is_mandatory'  => 'nullable|boolean',
        ], ['document_name.required' => 'Enter the document name.', 'folder_id.in' => 'Choose a Drone folder.']);
        $survey = DroneSurvey::findOrFail($data['survey_id']);
        $this->guardCompleted($survey);
        $name = trim($data['document_name']);
        if (DroneDocument::where('drone_survey_id', $data['survey_id'])->where('folder_id', $data['folder_id'])->where('document_name', $name)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'A document with this name is already in the list.']);
        }
        $doc = DroneDocument::create([
            'drone_survey_id' => $data['survey_id'],
            'folder_id'       => $data['folder_id'],
            'document_name'   => $name,
            'is_mandatory'    => (bool) ($data['is_mandatory'] ?? false),
            'is_custom'       => true,
            'status'          => 'pending',
        ]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$name}' added.", 'doc' => $this->docPayload($doc)]);
    }

    public function downloadDocument(Request $request, int $id)
    {
        $doc = DroneDocument::findOrFail($id);
        $path = DroneDocument::absolutePathFor($doc->file_path);
        abort_unless($path, 404);
        return $request->boolean('inline')
            ? response()->file($path)
            : response()->download($path, $doc->file_name ?: basename($path));
    }
}
