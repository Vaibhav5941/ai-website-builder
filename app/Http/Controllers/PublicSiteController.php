<?php

namespace App\Http\Controllers;

use App\Models\BusinessProject;
use Illuminate\Support\Facades\Storage;

class PublicSiteController extends Controller
{
    public function show(string $slug)
    {
        [$project, $site] = $this->published($slug);

        return view('sites.show', [
            'site' => $site,
            'photoUrl' => fn (int $id) => route('sites.photo', [$project->slug, $id]),
            'isPreview' => false,
        ]);
    }

    public function photo(string $slug, int $photo)
    {
        [$project, $site] = $this->published($slug);
        // Only photos that are part of the published snapshot are public.
        abort_unless(in_array($photo, array_column($site['photos'], 'id'), true), 404);
        $file = $project->files()->where('kind', 'photo')->findOrFail($photo);
        abort_unless(Storage::disk('local')->exists($file->disk_path), 404);

        return Storage::disk('local')->response($file->disk_path, null,
            ['Content-Type' => $file->mime_type, 'Cache-Control' => 'public, max-age=300']);
    }

    /** @return array{0:BusinessProject,1:array} */
    private function published(string $slug): array
    {
        $project = BusinessProject::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $version = $project->publishedVersion;
        abort_unless($version && $version->business_project_id === $project->id, 404);

        return [$project, $version->payload];
    }
}
