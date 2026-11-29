@php
    $steps = [
        'projects.edit' => 'Details', 'files.index' => 'Files', 'research.index' => 'Research',
        'facts.index' => 'Review facts', 'generate.create' => 'Generate', 'editor.show' => 'Edit', 'preview.show' => 'Preview and publish',
    ];
    $names = array_keys($steps);
    $current = array_search($step, $names, true);
@endphp
<div class="mb-6">
    <p class="text-sm"><a class="link" href="{{ route('dashboard') }}">← Dashboard</a></p>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold text-slate-900">{{ $project->name }}</h1>
        <span class="{{ $project->isPublished() ? 'badge-green' : 'badge-gray' }}">{{ $project->isPublished() ? 'Published' : 'Draft' }}</span>
        @if ($project->hasUnpublishedChanges())<span class="badge-amber">Changes not yet published</span>@endif
    </div>
    <nav aria-label="Project steps" class="mt-4 overflow-x-auto">
        <ol class="flex min-w-max gap-2 pb-1">
            @foreach ($steps as $routeName => $label)
                <li>
                    <a href="{{ route($routeName, $project) }}" class="step {{ $step === $routeName ? 'step-active' : '' }}" @if ($step === $routeName) aria-current="step" @endif>
                        <span class="step-number">{{ $loop->iteration }}</span>{{ $label }}
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>
    <p class="mt-1 text-sm text-slate-600">Step {{ $current + 1 }} of {{ count($steps) }}</p>
</div>
@include('partials.errors')
