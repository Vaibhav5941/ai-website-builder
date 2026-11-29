<?php

namespace App\Http\Controllers;

use App\Core\SiteTheme;
use App\Models\BusinessProject;
use App\Services\FactService;
use App\Services\Gemini\GeminiException;
use App\Services\WebsiteService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenerationController extends Controller
{
    public function create(BusinessProject $project, FactService $facts)
    {
        $facts->syncConflicts($project);

        return view('projects.generate', [
            'project' => $project,
            'approvedCount' => $facts->approved($project)->count(),
            'pendingCount' => $project->facts()->where('status', 'pending')->count(),
            'conflictCount' => $project->conflicts()->where('status', 'open')->count(),
            'missing' => $facts->missing($project),
            'hasWebsite' => $project->pages()->exists(),
        ]);
    }

    public function store(Request $request, BusinessProject $project, WebsiteService $websites, FactService $facts)
    {
        $data = $request->validate([
            'theme_style' => ['required', Rule::in(array_keys(SiteTheme::STYLES))],
            'palette' => ['required', Rule::in(array_keys(SiteTheme::PALETTES))],
            'guidance' => ['nullable', 'string', 'max:300'],
            'replace' => [$project->pages()->exists() ? 'accepted' : 'nullable'],
        ], ['replace.accepted' => 'Confirm that your current sections and edits will be replaced.']);
        $project->update(['theme_style' => $data['theme_style'], 'palette' => $data['palette']]);
        set_time_limit(300);
        $facts->syncConflicts($project);

        try {
            $rejected = $websites->generate($project, $data['guidance'] ?? '');
        } catch (GeminiException $e) {
            return back()->withInput()->withErrors(['ai' => $e->getMessage().' Nothing was lost: your information and any existing website are unchanged.']);
        }

        return redirect()->route('editor.show', $project)
            ->with('toast', 'Website generated. Review every section before publishing.')
            ->with('rejected', $rejected);
    }
}
