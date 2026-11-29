@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Your websites</h1>
        <a class="btn-primary" href="{{ route('projects.create') }}">New website</a>
    </div>
    <div class="mt-5">@include('partials.errors')</div>
    <dl class="grid grid-cols-3 gap-3">
        @foreach (['Total projects' => $projects->count(), 'Drafts' => $projects->count() - $published, 'Published' => $published] as $label => $value)
            <div class="card"><dt class="text-sm text-slate-600">{{ $label }}</dt><dd class="mt-1 text-3xl font-bold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    @if ($projects->isEmpty())
        <div class="card mt-6 py-14 text-center">
            <h2 class="text-lg font-semibold">No websites yet</h2>
            <p class="mt-1 text-slate-600">Start with your business name and city. You can save a draft and come back.</p>
            <a class="btn-primary mt-5" href="{{ route('projects.create') }}">Build My Website</a>
        </div>
    @else
        <ul class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($projects as $project)
                <li class="card flex flex-col overflow-hidden !p-0">
                    @if ($project->pages->isNotEmpty())
                        <div class="thumb" aria-hidden="true"><iframe src="{{ route('preview.frame', $project) }}" loading="lazy" tabindex="-1" title="" sandbox="allow-same-origin"></iframe></div>
                    @else
                        <div class="grid h-44 place-items-center bg-slate-100 text-sm text-slate-600">No preview yet</div>
                    @endif
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-semibold">{{ $project->name }}</h2>
                            <span class="{{ $project->isPublished() ? 'badge-green' : 'badge-gray' }}">{{ $project->isPublished() ? 'Published' : 'Draft' }}</span>
                        </div>
                        <p class="text-sm text-slate-600">{{ $project->profile->city }} · Updated {{ ($project->draft_updated_at ?? $project->updated_at)->diffForHumans() }}</p>
                        @if ($project->hasUnpublishedChanges())<p class="mt-1"><span class="badge-amber">Changes not yet published</span></p>@endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a class="btn-secondary" href="{{ route($project->pages->isNotEmpty() ? 'editor.show' : 'projects.edit', $project) }}">Edit</a>
                            @if ($project->pages->isNotEmpty())<a class="btn-secondary" href="{{ route('preview.show', $project) }}">{{ $project->isPublished() ? 'Preview' : 'Preview and publish' }}</a>@endif
                            @if ($project->isPublished())
                                <a class="btn-secondary" href="{{ route('sites.show', $project->slug) }}" target="_blank" rel="noopener">View</a>
                                <form method="POST" action="{{ route('publish.destroy', $project) }}" data-confirm="Unpublish this website? Visitors will no longer be able to open it.">@csrf @method('DELETE')<button class="btn-secondary">Unpublish</button></form>
                            @endif
                            <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Delete “{{ $project->name }}”, including its files and published website? This cannot be undone.">@csrf @method('DELETE')<button class="btn-danger-quiet">Delete</button></form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
