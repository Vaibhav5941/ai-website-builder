@extends('layouts.app')
@section('title', 'Preview and publish')
@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    @include('partials.project-header', ['step' => 'preview.show'])
    <div class="card">
        @if ($project->isPublished())
            <p class="font-semibold text-emerald-800">Published at <a class="link break-all" href="{{ route('sites.show', $project->slug) }}" target="_blank" rel="noopener">{{ route('sites.show', $project->slug) }}</a></p>
            @if (in_array(parse_url(route('sites.show', $project->slug), PHP_URL_HOST), ['localhost', '127.0.0.1'], true))
                <p class="alert-warn mt-2">This is a local address. Only this computer can open it. To share it, deploy the app or use a tunnel (see README).</p>
            @endif
        @else
            <p>This is a private draft. Nobody else can see it.</p>
        @endif
        @if ($blockers)
            <div class="alert-warn mt-3"><p class="font-semibold">Before you can publish:</p><ul class="list-disc pl-5">@foreach ($blockers as $b)<li>{{ $b }}</li>@endforeach</ul></div>
        @else
            <form method="POST" action="{{ route('publish.store', $project) }}" class="mt-3 flex flex-wrap items-center gap-3">@csrf
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reviewed" value="1" required> I have checked that everything on this website is true.</label>
                <button class="btn-primary">{{ $project->isPublished() ? 'Republish with latest changes' : 'Publish website' }}</button>
            </form>
        @endif
        @if ($project->isPublished())
            <form method="POST" action="{{ route('publish.destroy', $project) }}" class="mt-3" data-confirm="Unpublish this website? Visitors will no longer be able to open it.">@csrf @method('DELETE')<button class="btn-danger-quiet">Unpublish</button></form>
        @endif
    </div>
    <div x-data="{ width: '100%' }" class="mt-5">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Preview size">
            @foreach (['100%' => 'Desktop', '768px' => 'Tablet', '390px' => 'Mobile'] as $w => $label)
                <button type="button" class="btn-secondary" :class="width === '{{ $w }}' && '!bg-slate-900 !text-white'" :aria-pressed="width === '{{ $w }}'" @click="width = '{{ $w }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="mt-3 overflow-x-auto rounded-xl bg-slate-200 p-3">
            <iframe src="{{ route('preview.frame', $project) }}" title="Website preview" class="mx-auto block h-[80vh] max-w-none rounded-lg bg-white shadow" :style="{ width: width }" style="width: 100%" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"></iframe>
        </div>
    </div>
</div>
@endsection
