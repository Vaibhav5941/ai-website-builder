<?php

namespace App\Http\Controllers;

use App\Models\BusinessProject;
use App\Models\UploadedFileRecord;
use App\Services\FactService;
use App\Services\Files\FileStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FileController extends Controller
{
    public function index(BusinessProject $project)
    {
        return view('projects.files', ['project' => $project, 'files' => $project->files()->latest('id')->get()]);
    }

    public function store(Request $request, BusinessProject $project, FileStore $store)
    {
        $request->validate([
            'kind' => ['required', Rule::in(array_keys(config('sitebuilder.uploads.kinds')))],
            'file' => ['required', 'file', 'max:10240'],
        ], ['file.uploaded' => 'The upload failed. The file may exceed the PHP upload limit (see the setup guide).']);
        if ($project->files()->count() >= config('sitebuilder.uploads.max_files')) {
            throw ValidationException::withMessages(['file' => 'This project has reached its file limit.']);
        }
        $file = $store->store($project, $request->file('file'), $request->input('kind'));
        $message = "Uploaded {$file->original_name}.";

        if ($request->expectsJson()) {
            $request->session()->flash('toast', $message);

            return response()->json(['message' => $message], 201);
        }

        return back()->with('toast', $message);
    }

    public function show(BusinessProject $project, UploadedFileRecord $file)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->disk_path), 404);

        // Only re-encoded images are displayed inline; documents are always downloaded.
        return $file->isImage()
            ? $disk->response($file->disk_path, null, ['Content-Type' => $file->mime_type])
            : $disk->download($file->disk_path, basename(str_replace('%', '', $file->original_name)));
    }

    public function update(Request $request, BusinessProject $project, UploadedFileRecord $file)
    {
        abort_unless($file->kind === 'photo', 404);
        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:200']]);
        $file->update(['alt_text' => $data['alt_text'] ?? null, 'use_on_site' => $request->boolean('use_on_site')]);
        $project->touchDraft();

        return back()->with('toast', 'Photo settings saved.');
    }

    public function destroy(BusinessProject $project, UploadedFileRecord $file, FileStore $store, FactService $facts)
    {
        // A live website keeps showing its published photos until unpublished or republished.
        $live = $project->publishedVersion?->payload['photos'] ?? [];
        if (in_array($file->id, array_column($live, 'id'), true)) {
            return back()->withErrors(['file' => 'This photo is on your published website. Untick it, republish, then delete it.']);
        }
        $store->delete($file); // Its source and extracted facts are removed by cascade.
        $facts->syncConflicts($project);
        $project->touchDraft();

        return back()->with('toast', 'File deleted, along with facts extracted from it.');
    }
}
