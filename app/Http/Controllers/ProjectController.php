<?php

namespace App\Http\Controllers;

use App\Core\SiteTheme;
use App\Http\Requests\ProjectRequest;
use App\Models\BusinessProject;
use App\Services\ResearchService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    public function create()
    {
        return view('projects.form', ['project' => null]);
    }

    public function store(ProjectRequest $request, ResearchService $research)
    {
        $project = DB::transaction(function () use ($request, $research) {
            $theme = SiteTheme::defaultsFor($request->validated('category'));
            $project = $request->user()->projects()->create([
                'name' => $request->validated('name'), 'theme_style' => $theme['style'], 'palette' => $theme['palette'],
            ]);
            $project->profile()->create($request->profileData());
            $research->syncOwnerFacts($project);

            return $project;
        });

        return redirect()->route('files.index', $project)->with('toast', 'Draft saved. Now add your files.');
    }

    public function edit(BusinessProject $project)
    {
        return view('projects.form', ['project' => $project->load('profile')]);
    }

    public function update(ProjectRequest $request, BusinessProject $project, ResearchService $research)
    {
        DB::transaction(function () use ($request, $project, $research) {
            $project->update(['name' => $request->validated('name')]);
            $project->profile->update($request->profileData());
            $research->syncOwnerFacts($project);
            $project->touchDraft();
        });

        return redirect()->route($request->input('action') === 'continue' ? 'files.index' : 'projects.edit', $project)
            ->with('toast', 'Details saved.');
    }

    public function destroy(BusinessProject $project)
    {
        $directory = "projects/{$project->id}";
        $project->delete();
        Storage::disk('local')->deleteDirectory($directory);

        return redirect()->route('dashboard')->with('toast', 'Project deleted.');
    }
}
