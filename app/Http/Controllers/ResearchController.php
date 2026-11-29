<?php

namespace App\Http\Controllers;

use App\Models\BusinessProject;
use App\Models\BusinessSource;
use App\Services\FactService;
use App\Services\ResearchService;
use Illuminate\Http\Request;

class ResearchController extends Controller
{
    public function index(BusinessProject $project)
    {
        return view('projects.research', [
            'project' => $project->load('profile'),
            'sources' => $project->sources()->withCount('facts')->orderBy('id')->get(),
        ]);
    }

    public function run(BusinessProject $project, ResearchService $research)
    {
        set_time_limit(300);
        $research->run($project);

        return redirect()->route('research.index', $project)
            ->with('toast', 'Research finished. Check the status of each source below.');
    }

    public function paste(Request $request, BusinessProject $project, BusinessSource $source, ResearchService $research)
    {
        abort_unless(in_array($source->type, ['website', 'social', 'google_listing'], true), 404);
        $data = $request->validate(['content' => ['required', 'string', 'min:10', 'max:15000']]);
        set_time_limit(180);
        $research->ingestPastedText($project, $source, $data['content']);

        return back()->with('toast', 'Text processed. Check the source status, then review the facts.');
    }

    public function match(Request $request, BusinessProject $project, BusinessSource $source, FactService $facts)
    {
        $data = $request->validate(['decision' => ['required', 'in:matched,rejected']]);
        $source->update([
            'match_status' => $data['decision'],
            'match_details' => array_merge($source->match_details ?? [], ['decided_by_owner' => true]),
        ]);
        $facts->syncConflicts($project);
        $project->touchDraft();

        return back()->with('toast', $data['decision'] === 'matched'
            ? 'Marked as your business. Its facts are ready to review.'
            : 'Marked as a different business. Its facts will not be used.');
    }
}
