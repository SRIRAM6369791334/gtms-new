<?php

namespace App\Http\Middleware;

use App\Models\Folder;
use App\Services\ApplicationEditAccess as Access;
use App\Services\ApplicationTrash;
use App\Support\CompletedEdit;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CorrectionWorkflow
{
    // Only the named positive decisions are available through a temporary grant.
    private const REVIEWS = [
        'application.document.status' => ['lease', 'id', 'status', ['validated']],
        'mining.document.validate' => ['mining', 'id', 'action', ['pass']],
        'eviron.documents.review' => ['environment', 'document', 'status', ['approved']],
        'environment-b2.documents.review' => ['environment', 'document', 'status', ['validated', 'approved']],
        'ppt-department.documents.status' => ['ppt', 'id', 'status', ['validated']],
        'nabet.api.documents.scrutiny' => ['nabet', 'document', 'scrutiny_status', ['verified']],
    ];

    private const MOVES = [
        'application.moveToMining' => 'lease',
        'mining.application.moveToEnvironment' => 'mining',
        'eviron.submitSc1ToPpt' => 'environment',
        'eviron.submitSc2ToPpt' => 'environment',
        'eviron.submitB2ToPpt' => 'environment',
        'eviron.moveToDgps' => 'environment',
        'ec-certificate.moveToDgps' => 'ec_certificate',
        'dgps-survey.moveToDrone' => 'dgps',
    ];

    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $name = $request->route()->getName();
        $regular = $request->user()->canAny($permissions);
        // The normal Lease edit permission alone does not unlock approved documents.
        if ($regular && ($name !== 'application.document.status' || CompletedEdit::allowed())) {
            return $next($request);
        }

        $review = self::REVIEWS[$name] ?? null;
        $module = $review[0] ?? self::MOVES[$name] ?? null;
        abort_unless($module, 403);

        return DB::transaction(function () use ($request, $next, $name, $module, $review, $regular) {
            $class = ApplicationTrash::TYPES[$module][0];
            $id = $request->route('id');
            if ($review) {
                [, $param, $field, $allowed] = $review;
                $bound = $request->route($param);
                $documentId = $bound instanceof Model ? $bound->getKey() : $bound;
                $relation = (new $class)->documents();
                $id = $relation->getRelated()->newQuery()->whereKey($documentId)->value($relation->getForeignKeyName());
                abort_unless($id && ($name !== 'eviron.documents.review' || (int) $id === (int) $request->route('id')), 403);
            }

            // Match the correction wizard's lock order: application, grant, document.
            $app = $class::lockForUpdate()->findOrFail($id);
            if ($regular && $name === 'application.document.status' && $app->status !== 'approved') {
                return $next($request);
            }
            abort_unless(Access::workflowStage($module, $app), 403);
            $grant = Access::authorizeUser($module, $app);
            if ($review) {
                abort_unless(in_array($request->input($field), $allowed, true), 403);
                $doc = $app->documents()->lockForUpdate()->findOrFail($documentId);
                abort_unless(Access::reviewable($module, $doc), 403, 'Only pending uploads can be validated.');
                if ($bound instanceof Model) {
                    $request->route()->setParameter($param, $doc);
                }
            } elseif ($module === 'environment') {
                // Re-submitting an already linked presentation would reset the project status.
                if ($name !== 'eviron.moveToDgps') {
                    $link = $name === 'eviron.submitSc2ToPpt' ? 'ppt_stage_2_id' : 'ppt_stage_1_id';
                    abort_if($app->$link, 409, 'This presentation has already been submitted.');
                }
                // B1 changes checklists between ToR and EIA. Ignore inactive folders.
                $folders = Folder::activeFor('environment')->whereIn('name', $app->folder_names)->pluck('id');
                $pending = $app->documents()
                    ->where(fn ($q) => $q->whereIn('folder_id', $folders)->orWhereNull('folder_id'))
                    ->lockForUpdate()->get()->contains(function ($doc) {
                        if (array_key_exists('is_current', $doc->getAttributes()) && ! $doc->is_current) {
                            return false;
                        }

                        return Access::reviewable('environment', $doc) || $doc->status === 'revision_required'
                            || (blank($doc->file_path) && $doc->isMandatory());
                    });
                abort_if($pending, 422, 'Upload required documents and validate pending files before moving.');
            }

            // The request may have waited for a row lock past the deadline.
            abort_unless(now()->lt($grant->expires_at), 403, 'Edit access has ended.');
            $request->attributes->set('correction_workflow', true);
            $response = $next($request);
            // Laravel may have converted a controller exception into a response.
            if ($response->exception ?? null) {
                throw $response->exception;
            }
            if ($response->getStatusCode() >= 400 || ($response instanceof RedirectResponse
                && array_intersect(['error', 'errors'], session('_flash.new', [])))) {
                return $response;
            }
            if ($review) {
                Access::log($grant, 'Document validated', [[
                    'label' => 'Document #'.$documentId, 'before' => $module === 'nabet' ? 'Pending' : 'Uploaded',
                    'after' => $request->input($field) === 'pass' ? 'Validated' : ucfirst($request->input($field)),
                ]]);
            } else {
                Access::log($grant, 'Move requested', [[
                    'label' => 'Transfer', 'before' => $module, 'after' => match ($name) {
                        'application.moveToMining' => 'Mining',
                        'mining.application.moveToEnvironment' => 'Environment',
                        'dgps-survey.moveToDrone' => 'Drone',
                        'ec-certificate.moveToDgps', 'eviron.moveToDgps' => 'DGPS',
                        default => 'PPT',
                    },
                ]]);
            }

            // Creating the next draft never grants permission to open its editor.
            if (in_array($module, ['mining', 'environment', 'ec_certificate', 'dgps'], true) && ! $review) {
                if ($response instanceof JsonResponse) {
                    $data = $response->getData(true);
                    if (($data['status'] ?? null) === 1) {
                        $data['stay_on_source'] = true;
                        unset($data['redirect'], $data['ppt_url'], $data['ppt_step_url']);
                        $response->setData($data);
                    }
                } elseif ($response instanceof RedirectResponse) {
                    return back();
                }
            }

            return $response;
        });
    }
}
