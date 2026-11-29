<?php

namespace App\Http\Controllers;

use App\Models\BusinessProject;
use App\Services\PublishService;
use App\Services\WebsiteService;
use Illuminate\Http\Request;

class PublishController extends Controller
{
    public function preview(BusinessProject $project, PublishService $publisher)
    {
        return view('projects.preview', ['project' => $project, 'blockers' => $publisher->blockers($project)]);
    }

    public function frame(BusinessProject $project, WebsiteService $websites)
    {
        return response()->view('sites.show', [
            'site' => $websites->snapshot($project),
            'photoUrl' => fn (int $id) => route('files.show', [$project, $id]),
            'isPreview' => true,
        ])->header('X-Robots-Tag', 'noindex');
    }

    public function publish(Request $request, BusinessProject $project, PublishService $publisher)
    {
        $request->validate(['reviewed' => ['accepted']],
            ['reviewed.accepted' => 'Confirm that you have checked the information on your website.']);
        $publisher->publish($project);

        return redirect()->route('preview.show', $project)->with('toast', 'Your website is published.');
    }

    public function unpublish(BusinessProject $project, PublishService $publisher)
    {
        $publisher->unpublish($project);

        return back()->with('toast', 'Website unpublished. Its public address now shows "not found".');
    }
}
