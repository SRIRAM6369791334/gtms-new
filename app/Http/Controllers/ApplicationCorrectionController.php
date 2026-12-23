<?php

namespace App\Http\Controllers;

use App\Services\ApplicationEditAccess as Access;
use App\Services\ApplicationTrash;
use App\Services\CorrectionFields;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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
            $customer = $app->customer_id ? $app->customer()->withoutTrashed()
                ->first(['id', 'mimas_no', 'customer_name', 'company_name', 'email']) : null;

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
        return DB::transaction(function () use ($request, $module, $id) {
            $app = Access::record($module, $id);
            $grant = Access::authorizeUser($module, $app);
            $input = $request->validate([
                'grant_id' => 'required|integer', 'version' => 'required|integer', 'base' => 'required|string|size:64',
                'action' => 'required|in:draft,submit', 'fields' => 'present|array',
            ]);
            $form = new CorrectionFields($module, $app);
            abort_unless($grant->id == $input['grant_id'] && $grant->version == $input['version']
                && hash_equals($form->fingerprint(), $input['base']), 409, 'This application changed. Reopen the form before editing.');
            $draft = $input['action'] === 'draft';
            $values = $form->validate($input['fields'], $draft);
            $version = $grant->version + 1;
            if (! $draft) {
                $changes = $form->apply($values);
                Access::log($grant, 'Submitted', $changes);
            }
            // Check the clock again at write time. A failed check rolls back the entire correction.
            $saved = DB::table('application_edit_grants')->where('id', $grant->id)
                ->whereNull('revoked_at')->where('expires_at', '>', now())->where('version', $grant->version)
                ->update(['version' => $version, 'updated_at' => now(),
                    'draft' => $draft && $values ? encrypt($values) : null,
                    'draft_base' => $draft && $values ? $input['base'] : null]);
            abort_unless($saved, 409, 'Access expired or the form changed. Reopen the application.');

            return response()->json(['version' => $version, 'now' => now()->timestamp,
                'until' => Carbon::parse($grant->expires_at)->timestamp]);
        }, 3);
    }
}
