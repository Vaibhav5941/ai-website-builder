<?php

namespace App\Http\Controllers;

use App\Core\FactCatalog;
use App\Models\BusinessProject;
use App\Models\ExtractedFact;
use App\Models\FactConflict;
use App\Services\FactService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FactController extends Controller
{
    public function index(BusinessProject $project, FactService $facts)
    {
        $facts->syncConflicts($project);
        $all = $project->facts()->with('source')->orderBy('fact_key')->orderBy('id')->get();
        $conflicts = $project->conflicts()->where('status', 'open')->get();

        return view('projects.facts', [
            'project' => $project,
            'conflicts' => $conflicts,
            'conflictFacts' => $all->where('status', '!=', 'rejected')
                ->filter(fn ($f) => $f->source->match_status === 'matched')->groupBy('group_key'),
            'facts' => $all,
            'held' => $conflicts->pluck('group_key')->all(),
            'missing' => $facts->missing($project),
            'unmatched' => $project->sources()->where('match_status', 'needs_confirmation')->whereHas('facts')->count(),
        ]);
    }

    public function store(Request $request, BusinessProject $project, FactService $facts)
    {
        $data = $request->validate([
            'fact_key' => ['required', Rule::in(array_keys(FactCatalog::TYPES))],
            'item_label' => ['nullable', 'required_if:fact_key,price', 'string', 'max:150'],
            'value' => ['required', 'string', 'max:1000'],
        ], ['item_label.required_if' => 'Say which item this price is for.']);
        $facts->create($project, $facts->manualSource($project), [
            'fact_key' => $data['fact_key'],
            'item_label' => FactCatalog::requiresItemLabel($data['fact_key']) ? $data['item_label'] : null,
            'value' => $data['value'], 'confidence' => 'high', 'evidence' => 'Added by the owner',
        ], 'confirmed');
        $facts->syncConflicts($project);

        return back()->with('toast', 'Fact added.');
    }

    public function update(Request $request, BusinessProject $project, ExtractedFact $fact, FactService $facts)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,confirmed,rejected']]);
        $fact->update($data);
        $facts->syncConflicts($project);

        return back()->with('toast', 'Fact updated.');
    }

    public function bulk(Request $request, BusinessProject $project, FactService $facts)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer'],
            'status' => ['required', 'in:confirmed,rejected']]);
        $facts->syncConflicts($project);
        $query = $project->facts()->whereKey($data['ids']); // Scoped: other projects' IDs match nothing.
        if ($data['status'] === 'confirmed') {
            // Conflicting and unconfirmed-business facts cannot be approved in bulk.
            $query->fromTrustedSource()->whereNotIn('group_key', $project->conflicts()->where('status', 'open')->pluck('group_key'));
        }
        $count = $query->update(['status' => $data['status']]);
        $facts->syncConflicts($project);

        return back()->with('toast', "$count fact(s) updated.");
    }

    public function resolve(Request $request, BusinessProject $project, FactConflict $conflict, FactService $facts)
    {
        $data = $request->validate([
            'choice' => ['required', 'string', 'regex:/^(custom|\d+)$/'],
            'custom_value' => ['nullable', 'required_if:choice,custom', 'string', 'max:1000'],
        ], ['custom_value.required_if' => 'Enter the correct value.']);
        abort_unless($conflict->status === 'open', 404);
        $custom = $data['choice'] === 'custom' ? $data['custom_value'] : null;
        $facts->resolve($project, $conflict, $custom === null ? (int) $data['choice'] : null, $custom);
        $facts->syncConflicts($project);

        return back()->with('toast', 'Conflict resolved. Check that your website text uses the chosen value.');
    }
}
