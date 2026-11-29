@extends('layouts.app')
@section('title', 'Files')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-8">
    @include('partials.project-header', ['step' => 'files.index'])
    <div class="card" x-data="uploader()">
        <h2 class="font-semibold">Upload a file</h2>
        <form method="POST" action="{{ route('files.store', $project) }}" enctype="multipart/form-data" @submit.prevent="send($event.target)" class="mt-3 grid gap-4 sm:grid-cols-[14rem_1fr_auto] sm:items-end">
            @csrf
            <div><label class="label" for="kind">File type</label><select class="input" id="kind" name="kind"><option value="document">Business document (PDF)</option><option value="price_list">Price list (CSV, PDF, image)</option><option value="photo">Business photo</option></select></div>
            <div><label class="label" for="file">File</label><input class="input" type="file" id="file" name="file" required accept=".pdf,.csv,.jpg,.jpeg,.png,.webp"></div>
            <button class="btn-primary" :disabled="busy">Upload</button>
        </form>
        <p class="help">PDF up to 10 MB, images up to 5 MB, CSV up to 1 MB. A CSV needs “item” (or “name”) and “price” columns. An optional “type” column accepts “service” or “product”.</p>
        <p class="help">Documents and price lists are sent to the Gemini API during research. Do not upload personal or confidential records.</p>
        <div x-show="busy" x-cloak class="mt-3"><progress class="w-full" max="100" :value="progress"></progress><p class="text-sm" aria-live="polite" x-text="progress < 100 ? `Uploading ${progress}%` : 'Checking the file…'"></p></div>
        <p x-show="error" x-cloak x-text="error" class="alert-error mt-3" role="alert"></p>
    </div>

    <div class="mt-6 space-y-3">
        @forelse ($files as $file)
            <div class="card flex flex-wrap items-start gap-4">
                @if ($file->isImage())<img src="{{ route('files.show', [$project, $file]) }}" alt="" class="h-20 w-24 rounded object-cover">@endif
                <div class="min-w-0 flex-1">
                    <p class="break-words font-medium"><a class="link" href="{{ route('files.show', [$project, $file]) }}">{{ $file->original_name }}</a></p>
                    <p class="text-sm text-slate-600">{{ str_replace('_', ' ', ucfirst($file->kind)) }} · {{ number_format($file->size / 1024) }} KB · {{ ['uploaded' => 'Uploaded', 'processed' => 'Read', 'failed' => 'Could not be read'][$file->status] ?? $file->status }}</p>
                    @if ($file->status_message)<p class="text-sm text-slate-600">{{ $file->status_message }}</p>@endif
                    @if ($file->kind === 'photo')
                        <form method="POST" action="{{ route('files.update', [$project, $file]) }}" class="mt-2 flex flex-wrap items-center gap-2">@csrf @method('PATCH')
                            <label class="sr-only" for="alt-{{ $file->id }}">Describe this photo</label>
                            <input class="input !w-64" id="alt-{{ $file->id }}" name="alt_text" maxlength="200" value="{{ $file->alt_text }}" placeholder="Describe this photo">
                            <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="use_on_site" value="1" @checked($file->use_on_site)> Use on website (I have the right to)</label>
                            <button class="btn-secondary">Save</button>
                        </form>
                    @endif
                </div>
                <form method="POST" action="{{ route('files.destroy', [$project, $file]) }}" data-confirm="Delete this file and any facts extracted from it?">@csrf @method('DELETE')<button class="btn-danger-quiet">Delete</button></form>
            </div>
        @empty
            <div class="card text-center text-slate-600">No files yet. Files are optional.</div>
        @endforelse
    </div>
    <div class="mt-6"><a class="btn-primary" href="{{ route('research.index', $project) }}">Continue to research</a></div>
</div>
@endsection
