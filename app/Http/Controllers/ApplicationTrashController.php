<?php

namespace App\Http\Controllers;

use App\Models\MiningApplication;
use App\Services\ApplicationTrash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApplicationTrashController extends Controller
{
    public function __construct(private ApplicationTrash $trash) {}

    public function index(Request $request)
    {
        $this->trash->authorize();
        $types = ApplicationTrash::TYPES;
        $request->validate(['module' => ['nullable', Rule::in(array_keys($types))], 'date' => 'nullable|date', 'q' => 'nullable|string|max:100', 'status' => 'nullable|string|max:100']);
        $history = $request->boolean('history');
        $trashCount = $this->trash->events()->where('in_trash', true)->count();
        $statuses = $this->trash->events()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status');
        $query = $this->trash->events()->orderByDesc('id');
        if (! $history) {
            $query->where('in_trash', true);
        }
        foreach (['module', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }
        if ($request->filled('q')) {
            $query->where('reference', 'like', '%'.$request->q.'%');
        }
        $events = $query->paginate(25)->withQueryString();
        $batches = $events->pluck('batch')->unique();
        $sizes = $this->trash->events()->whereIn('batch', $batches)->where('in_trash', true)
            ->selectRaw('batch, count(*) as total')->groupBy('batch')->pluck('total', 'batch');
        $replacements = $history ? [] : $this->trash->replacements($batches->all());
        $purges = DB::table('application_purges')
            ->whereIn('id', $events->pluck('purge_id')->filter()->unique())
            ->get()->keyBy('id');
        $pending = DB::table('application_file_removals')->whereNotNull('available_at')->count();
        $review = DB::table('application_file_removals')->whereNull('available_at')->count();

        return view('pages.trash.index', compact('types', 'history', 'events', 'pending', 'purges', 'review', 'trashCount', 'statuses', 'sizes', 'replacements'));
    }

    public function progress(Request $request)
    {
        $this->trash->authorize();
        $input = $request->validate(['ids' => 'required|array|max:25', 'ids.*' => 'uuid']);
        $html = DB::table('application_purges')->whereIn('id', $input['ids'])->get()
            ->mapWithKeys(fn ($progress) => [$progress->id => view('pages.trash.progress', compact('progress'))->render()]);

        return response()->json($html)->header('Cache-Control', 'no-store');
    }

    public function preview(Request $request, string $module, int $id, string $action)
    {
        $this->trash->authorize();

        $replacement = null;
        $backUrl = $action === 'trash' ? url()->previous() : route('trash.index', ['module' => $module]);
        if ($action === 'purge' && $module === 'mining' && $request->filled('replacement')) {
            $old = MiningApplication::onlyTrashed()->whereNotNull('lease_application_id')->whereNull('parent_plan_id')->findOrFail($id);
            $replacement = MiningApplication::where('lease_application_id', $old->lease_application_id)
                ->whereNull('parent_plan_id')->findOrFail($request->integer('replacement'));
            $backUrl = $replacement->status === 'draft'
                ? route('newapplication', ['resume' => $replacement->id])
                : route('projectfolder', ['id' => $replacement->id]);
        }

        $plan = $this->trash->plan($module, $id, $action);

        return view('pages.trash.preview', $plan + compact('module', 'id', 'action', 'replacement', 'backUrl') + ['types' => ApplicationTrash::TYPES]);
    }

    public function submit(Request $request, string $module, int $id, string $action)
    {
        $this->trash->authorize();
        abort_unless($request->isMethod($action === 'restore' ? 'POST' : 'DELETE'), 405);
        $input = $request->validate(['reason' => 'required|string|max:1000', 'token' => 'required|string|size:64',
            'confirm' => 'accepted', 'reference' => $action === 'purge' ? ['required', Rule::in([(string) $id])] : 'nullable']);
        $this->trash->apply($module, $id, $action, $input);
        $message = ['trash' => 'Moved to Trash', 'restore' => 'Applications restored', 'purge' => 'Application records removed. Check document cleanup progress below.'][$action];

        return redirect()->route('trash.index', ['module' => $module, 'history' => $action === 'purge' ? 1 : 0])->with('trash_message', $message);
    }
}
