<?php

namespace App\Http\Controllers;

use App\Models\EnvironmentProject;
use App\Models\MiningApplication;
use App\Models\PptApplication;
use App\Services\PptRevisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * PPT revision loop endpoints (see PptRevisionService):
 *   PPT  -> Mining / EC          (after the SEAC / SEIAA Agenda upload)
 *   Mining -> PPT / EC
 *   EC   -> PPT
 * A reason is mandatory for every move; errors come back per field.
 */
class PptRevisionController extends Controller
{
    public function __construct(private PptRevisionService $service)
    {
    }

    private const REASON_RULES = ['required', 'string', 'min:5', 'max:2000'];
    private const REASON_MESSAGES = [
        'reason.required' => 'Enter the reason for this move.',
        'reason.min'      => 'Describe the reason (at least 5 characters).',
        'target.required' => 'Choose where to move the application.',
        'target.in'       => 'Choose where to move the application.',
    ];

    public function fromPpt(Request $request, int $id)
    {
        $ppt = PptApplication::with('environmentProject.miningApplication')->findOrFail($id);
        $data = $request->validate([
            'target'      => 'required|in:mining,environment',
            'reason'      => self::REASON_RULES,
            'resume_step' => 'nullable|integer|min:1|max:7',
        ], self::REASON_MESSAGES);

        // Sending back reopens Mining / EC. After the PPT is approved (completed) only a Super Admin may do it.
        \App\Support\CompletedEdit::guard($ppt->isCompleted(), route('ppt-department.show', $ppt->id));

        return $this->run($request, fn () => $this->service->sendBack(
            $ppt, $data['target'], $data['reason'], (int) ($data['resume_step'] ?? 4), Auth::user()
        ), fn () => session()->forget(['ppt_wizard', 'ppt_wizard_id']));
    }

    public function fromMining(Request $request, int $id)
    {
        $mining = MiningApplication::with('revisionPpt.environmentProject')->findOrFail($id);
        $data = $request->validate([
            'target' => 'required|in:ppt,environment',
            'reason' => self::REASON_RULES,
        ], self::REASON_MESSAGES);

        return $this->run($request, fn () => $this->service->moveFromMining($mining, $data['target'], $data['reason'], Auth::user()),
            fn () => session()->forget('mining_wizard_draft_id'));
    }

    public function fromEnvironment(Request $request, int $id)
    {
        $env = EnvironmentProject::with('revisionPpt')->findOrFail($id);
        $data = $request->validate(['reason' => self::REASON_RULES], self::REASON_MESSAGES);

        return $this->run($request, fn () => $this->service->moveFromEnvironment($env, $data['reason'], Auth::user()));
    }

    private function run(Request $request, callable $action, ?callable $after = null)
    {
        $wantsJson = $request->ajax() || $request->wantsJson();
        try {
            $result = $action();
        } catch (InvalidArgumentException $e) {
            if ($wantsJson) {
                return response()->json(['status' => 0, 'message' => $e->getMessage(), 'errors' => ['target' => [$e->getMessage()]]], 422);
            }
            return back()->withErrors(['target' => $e->getMessage()])->withInput();
        }
        if ($after) {
            $after();
        }
        // the popup redirects in JS: keep the message for the next page
        session()->flash('success', $result['message']);
        return $wantsJson
            ? response()->json(['status' => 1, 'message' => $result['message'], 'redirect' => $result['url'], 'target' => $result['target'] ?? null])
            : redirect($result['url'])->with('success', $result['message']);
    }
}
