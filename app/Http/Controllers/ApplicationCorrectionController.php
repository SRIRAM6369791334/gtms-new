<?php

namespace App\Http\Controllers;

use App\Services\ApplicationEditAccess as Access;
use App\Services\ApplicationTrash;
use App\Services\CorrectionFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class ApplicationCorrectionController extends Controller
{
    public function manage(Request $request, string $module, int $id)
    {
        abort_unless(Access::manager(), 403);

        return DB::transaction(function () use ($request, $module, $id) {
            $app = Access::record($module, $id);
            if ($request->isMethod('post')) {
                $data = $request->validate([
                    'action' => 'required|in:grant,extend,revoke',
                    'user_id' => 'required_if:action,grant|integer',
                    'grant_id' => 'required_unless:action,grant|integer',
                    'duration' => 'exclude_if:action,revoke|required|regex:/^[a-zA-Z0-9 ]{1,32}$/D',
                    'until' => 'exclude_if:action,revoke|exclude_unless:duration,custom|required|date_format:Y-m-d\TH:i',
                ]);
                Access::set($module, $app, $data);
            }
            $grant = Access::current($module, $app);
            $users = $grant ? collect() : Access::candidates($module, $app);
            $history = DB::table('application_edit_history as h')
                ->join('application_edit_grants as g', 'g.id', '=', 'h.grant_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'h.actor_id')
                ->leftJoin('users as recipient', 'recipient.id', '=', 'g.user_id')
                ->where('g.module', $module)->where('g.application_id', $id)
                ->select('h.*', 'actor.name as actor', 'recipient.name as recipient', 'g.user_id')
                ->orderByDesc('h.id')->simplePaginate(10);
            $accounts = DB::table('users')->whereIn('id', array_filter([$app->created_by, $grant?->user_id]))
                ->get(['id', 'user_code', 'name', 'email'])->keyBy('id');
            $recipient = $accounts->get($grant?->user_id);
            $creator = $accounts->get($app->created_by)?->name;
            $customer = $app->customer_id ? $app->applicationCustomer($app->customer()->withoutTrashed()
                ->first(['id', 'mimas_no', 'customer_name', 'company_name', 'email'])) : null;

            return $this->panel('manage', $module, $app, compact('grant', 'users', 'creator', 'recipient', 'customer', 'history'));
        }, 3);
    }

    public function timing(string $module, int $id)
    {
        return DB::transaction(function () use ($module, $id) {
            $grant = Access::authorizeUser($module, Access::record($module, $id));
            $expiry = Carbon::parse($grant->expires_at);

            return response()->json(['grant_id' => $grant->id, 'until' => $expiry->timestamp,
                'display' => $expiry->format('d M Y, g:i A'), 'now' => now()->timestamp])
                ->header('Cache-Control', 'private, no-store');
        });
    }

    // Share the original admin wizard renderers, never their unrestricted write handlers.
    public function wizard(Request $request, string $module, int $id, int $step)
    {
        $steps = ['lease' => 8, 'mining' => 9, 'environment' => 5, 'ppt' => 7, 'ec_certificate' => 6, 'ec_compliance' => 8, 'dgps' => 6, 'drone' => 6, 'nabet' => 10];
        abort_unless($step >= 1 && $step <= ($steps[$module] ?? 0), 404);

        return DB::transaction(function () use ($request, $module, $id, $step, $steps) {
            $record = Access::record($module, $id);
            $grant = Access::authorizeUser($module, $record);
            abort_unless((int) $grant->id === $request->integer('grant'), 403, 'Reopen this application from the directory.');
            $request->attributes->set('correctionRecord', $record);
            $request->query->replace(['step' => $step, 'resume' => $id, 'grant' => $grant->id]);
            $form = new CorrectionFields($module, $record);
            $base = $form->fingerprint();
            $stale = $grant->draft && $base !== $grant->draft_base;
            $draft = $grant->draft && ! $stale ? decrypt($grant->draft) : [];
            [, $label,$key] = ApplicationTrash::TYPES[$module];
            $status = $record->survey_status ?? $record->status;
            $reference = $record->$key;
            $return = route(match ($module) {
                'lease' => 'application.index','mining' => 'miningplan.index','environment' => 'eviron.index','ppt' => 'ppt-department.index',
                'ec_certificate' => 'ec-certificate.index','ec_compliance' => 'ec-compliance.index','dgps' => 'dgps-survey.index',
                'drone' => 'drone-survey.index','nabet' => 'nabet.directory',
            });
            // Return to this dossier so the assigned user can validate uploads or transfer it.
            if (Access::workflowStage($module, $record)) {
                $return = route(match ($module) {
                    'lease' => 'viewapplication',
                    'mining' => 'process',
                    'environment' => 'eviron.show',
                    'ppt' => 'ppt-department.show',
                    'ec_certificate' => 'ec-certificate.show',
                    'dgps' => 'dgps-survey.show',
                    'nabet' => 'nabet.show',
                }, ['id' => $id]);
            }
            $total = $steps[$module];
            $urls = [];
            for ($n = 1; $n <= $total; $n++) {
                $urls[$n] = route('corrections.wizard', [$module, $id, $n, 'grant' => $grant->id]).(in_array($module, ['environment', 'nabet']) ? '&step='.$n : '');
            }
            $context = compact('module', 'step', 'total', 'urls', 'return', 'label', 'status', 'reference', 'form', 'grant', 'draft', 'stale', 'base')
                + ['app' => $record, 'record' => $record];
            $session = $request->session();
            $prior = $session->get('lease_draft');
            $oldInput = $session->get('_old_input');
            $session->forget('_old_input');
            try {
                if ($module === 'lease') {
                    $lease = app(CustomerController::class);
                    $record->load(['customer', 'district', 'category', 'mineral', 'minerals', 'mimasCredentials', 'handlers']);
                    $record->setRelation('documents', $form->documents->records);
                    $session->put('lease_draft', $lease->leaseWizardData($record));
                    $view = $lease->{'step'.$step}($request);
                    if ($step === 5) {
                        $view->with('isSubmittedDossier', false);
                    }
                } else {
                    $view = match ($module) {
                        'mining' => app(MiningController::class)->newApplication($request),
                        'environment' => app(EnverionsoneController::class)->renderWizard($request, $record->load(['customer', 'miningApplication', 'documents'])),
                        'ppt' => app(PptDepartmentController::class)->wizard($step, $request),
                        'ec_certificate' => app(EcCertificateController::class)->wizard($step, $request),
                        'ec_compliance' => app(EcComplianceController::class)->wizard($step, $request),
                        'dgps' => app(DgpsSurveyController::class)->wizard($step, $request),
                        'drone' => app(DroneSurveyController::class)->wizard($step, $request),
                        'nabet' => app(NabetController::class)->wizard($id),
                    };
                }
                if (! $view instanceof View) {
                    return $view;
                }
                if ($module === 'ppt') {
                    $view->with(['revisionTargets' => [], 'linkableProjects' => collect()]);
                }
                if ($module === 'environment') {
                    $view->with('categoryLocked', true);
                }
                if (isset($view->getData()['customers']) && $module !== 'nabet') {
                    $onlyCustomer = $record->customer;
                    $view->with('customers', $onlyCustomer ? $onlyCustomer->newCollection([$onlyCustomer->makeHidden(['email_password', 'parivesh_password'])]) : new Collection);
                }
                $linkedLists = ['leaseApps' => 'lease_application_id', 'miningApps' => 'mining_application_id', 'envProjects' => 'environment_project_id',
                    'ecCertificates' => 'ec_certificate_id', 'dgpsSurveys' => 'dgps_survey_id'];
                if ($module === 'ec_certificate') {
                    $linkedLists['projects'] = 'environment_project_id';
                }
                foreach ($linkedLists as $list => $keyName) {
                    if (isset($view->getData()[$list])) {
                        $view->with($list, $view->getData()[$list]->where('id', $record->$keyName)->values());
                    }
                }
                $html = $view->with('correctionWizard', $context)->render();

                return response($html)->header('Cache-Control', 'private, no-store')->header('Content-Security-Policy', "form-action 'none'");
            } finally {
                if ($module === 'lease') {
                    if ($prior === null) {
                        $session->forget('lease_draft');
                    } else {
                        $session->put('lease_draft', $prior);
                    }
                }
                if ($oldInput !== null) {
                    $session->put('_old_input', $oldInput);
                }
            }
        });
    }

    public function edit(string $module, int $id)
    {
        return DB::transaction(function () use ($module, $id) {
            $app = Access::record($module, $id);
            $grant = Access::authorizeUser($module, $app);
            $form = new CorrectionFields($module, $app);
            $base = $form->fingerprint();
            $stale = $grant->draft && $base !== $grant->draft_base;
            $draft = $grant->draft && ! $stale ? decrypt($grant->draft) : [];

            return $this->panel('edit', $module, $app, compact('form', 'grant', 'base', 'draft', 'stale'));
        });
    }

    private function panel($view, $module, $app, $data)
    {
        [, $label,$key] = ApplicationTrash::TYPES[$module];
        $reference = $app->$key ?: "$label #$app->id";
        $status = $app->survey_status ?? $app->status;
        if ($module === 'environment' && $status === 'draft' && ! $app->is_intake_draft) {
            $status = 'Submitted';
        }
        $data += compact('app', 'module', 'label', 'reference', 'status');

        return response()->json([
            'html' => view('pages.corrections.'.$view, $data)->render(),
            'until' => $data['grant'] ? Carbon::parse($data['grant']->expires_at)->timestamp : null,
            'now' => now()->timestamp,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, string $module, int $id)
    {
        $documents = null;
        try {
            return DB::transaction(function () use ($request, $module, $id, &$documents) {
                $app = Access::record($module, $id);
                $grant = Access::authorizeUser($module, $app);
                if ($request->has('fields_json')) {
                    $request->validate(['fields_json' => 'required|string|json']);
                    $fields = json_decode($request->input('fields_json'), true);
                    if (is_array($fields)) {
                        foreach ($fields as $name => $value) {
                            if (is_string($value) && ! str_ends_with($name, 'password')) {
                                $fields[$name] = trim($value) === '' ? null : trim($value);
                            }
                        }
                    }
                    $request->merge(['fields' => $fields]);
                }
                $input = $request->validate([
                    'uploads' => 'sometimes|array', 'new_document' => 'sometimes|array',
                    'grant_id' => 'required|integer', 'version' => 'required|integer', 'base' => 'required|string|size:64',
                    'slot' => 'required_if:action,remove|string|max:80|regex:/^[a-z0-9_]+$/D',
                    'action' => 'required|in:draft,submit,upload,remove', 'fields' => 'present|array',
                ]);
                $form = new CorrectionFields($module, $app);
                abort_unless($grant->id == $input['grant_id'] && $grant->version == $input['version']
                    && hash_equals($form->fingerprint(), $input['base']), 409, 'This application changed. Reopen the form before editing.');
                $draft = $input['action'] === 'draft';
                $upload = $input['action'] === 'upload';
                $remove = $input['action'] === 'remove';
                $result = [];
                $files = $request->file('uploads', []);
                if ($upload) {
                    // An immediate upload must never submit other unsaved form fields.
                    $slot = array_key_first($files);
                    abort_unless($module === 'lease' && ! $input['fields'] && count($files) === 1
                        && in_array($slot, $form->documents->checklist, true), 422, 'Choose one file from this lease checklist.');
                    $item = array_search($slot, $form->documents->checklist, true);
                }
                $values = $form->validate($input['fields'], $draft);
                $version = $grant->version + 1;
                if (! $draft) {
                    $documents = $form->documents;
                    if ($remove) {
                        abort_if($files || $input['fields'] || isset($input['new_document']), 422, 'Remove one file at a time.');
                        $changes = $documents->removeUpload($input['slot'], $grant);
                    } else {
                        $changes = $form->apply($values, $files, $input['new_document'] ?? [], $grant);
                    }
                    Access::log($grant, 'Submitted', $changes);
                }
                $draftData = $draft && $values ? encrypt($values) : null;
                $draftBase = $draftData ? $input['base'] : null;
                if ($upload || $remove) {
                    $updated = new CorrectionFields($module, Access::record($module, $id));
                    $result = ['base' => $updated->fingerprint()];
                    if ($upload) {
                        $current = $updated->documents->checklist[$item];
                        $document = $updated->documents->slots[$current]['row'];
                        $result['document'] = [
                            'slot' => $current, 'name' => $document['file_name'], 'size' => $document['file_size'], 'url' => asset($document['file_path']),
                        ];
                    }
                    $draftData = $grant->draft;
                    $draftBase = $draftData && $grant->draft_base === $input['base'] ? $result['base'] : $grant->draft_base;
                }
                // Check the clock again at write time. A failed check rolls back the entire correction.
                $saved = DB::table('application_edit_grants')->where('id', $grant->id)
                    ->whereNull('revoked_at')->where('expires_at', '>', now())->where('version', $grant->version)
                    ->update(['version' => $version, 'updated_at' => now(),
                        'draft' => $draftData,
                        'draft_base' => $draftBase]);
                abort_unless($saved, 409, 'Access expired or the form changed. Reopen the application.');

                return response()->json($result + ['version' => $version, 'now' => now()->timestamp,
                    'until' => Carbon::parse($grant->expires_at)->timestamp]);
            });
        } catch (\Throwable $error) {
            $documents?->cleanup();
            throw $error;
        }
    }
}
