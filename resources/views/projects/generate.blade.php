@extends('layouts.app')
@section('title', 'Generate')
@section('content')
<div class="mx-auto max-w-3xl px-4 py-8">
    @include('partials.project-header', ['step' => 'generate.create'])
    <div class="card">
        <p><strong>{{ $approvedCount }}</strong> approved facts will be used. @if ($pendingCount)<strong>{{ $pendingCount }}</strong> are waiting for review and will be left out.@endif</p>
        @if ($conflictCount)<p class="alert-warn mt-3">{{ $conflictCount }} conflict(s) are unresolved and left out. <a class="link" href="{{ route('facts.index', $project) }}">Resolve them</a></p>@endif
        @if ($missing)<div class="mt-3 text-sm"><p class="font-medium">Still missing:</p><ul class="list-disc pl-5">@foreach ($missing as $item)<li>{{ $item }}</li>@endforeach</ul><a class="link" href="{{ route('facts.index', $project) }}">Add information</a></div>@endif
    </div>
    <form method="POST" action="{{ route('generate.store', $project) }}" class="card mt-5 space-y-4" data-loading="AI is writing your website…">
        @csrf
        <fieldset><legend class="label">Design style</legend>
            <div class="flex flex-wrap gap-2">@foreach (\App\Core\SiteTheme::STYLES as $key => $label)<label class="choice"><input type="radio" name="theme_style" value="{{ $key }}" @checked(old('theme_style', $project->theme_style) === $key)> {{ $label }}</label>@endforeach</div>
        </fieldset>
        <fieldset><legend class="label">Colour palette</legend>
            <div class="flex flex-wrap gap-2">@foreach (\App\Core\SiteTheme::PALETTES as $key => $colours)<label class="choice"><input type="radio" name="palette" value="{{ $key }}" @checked(old('palette', $project->palette) === $key)> <span class="inline-block h-4 w-4 rounded-full" style="background: {{ $colours[0] }}"></span> {{ ucfirst($key) }}</label>@endforeach</div>
        </fieldset>
        <div><label class="label" for="guidance">Tone preference (optional)</label><input class="input" id="guidance" name="guidance" maxlength="300" value="{{ old('guidance') }}" placeholder="For example: friendly and brief"><p class="help">Affects wording only. Add new information as facts.</p></div>
        @if ($hasWebsite)<label class="flex gap-2 text-sm"><input type="checkbox" name="replace" value="1" required> Replace my current sections and edits. A backup copy is kept in the database. Your published website does not change.</label>@endif
        <button class="btn-primary">{{ $hasWebsite ? 'Generate again' : 'Generate my website' }}</button>
    </form>
</div>
@endsection
