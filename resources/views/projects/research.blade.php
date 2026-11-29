@extends('layouts.app')
@section('title', 'Research')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-8">
    @include('partials.project-header', ['step' => 'research.index'])
    <div class="card">
        <h2 class="font-semibold">Read your sources</h2>
        <p class="mt-1 text-sm text-slate-600">The app reads your uploaded documents and the single page behind each link, where the site allows it. It does not search the web, log in, or get past bot checks.</p>
        <form method="POST" action="{{ route('research.run', $project) }}" class="mt-3" data-loading="Researching your sources…">@csrf<button class="btn-primary">{{ $sources->count() > 1 ? 'Run research again' : 'Start research' }}</button></form>
    </div>

    @php $toDecide = $sources->where('match_status', 'needs_confirmation')->where('facts_count', '>', 0); @endphp
    @if ($toDecide->isNotEmpty())
        <div class="alert-warn mt-5" role="status"><p class="font-semibold">Is this your business?</p><p>Businesses can share a name. Compare each possible match below. Nothing from it is used unless you confirm it. If two matches are different businesses, confirm only yours.</p>
            <p class="mt-1">Your details: <strong>{{ $project->name }}</strong>, {{ $project->profile->city }}@if ($project->profile->address), {{ $project->profile->address }}@endif @if ($project->profile->phone) · {{ $project->profile->phone }}@endif</p></div>
    @endif

    <ul class="mt-5 space-y-3">
        @foreach ($sources as $source)
            <li class="card">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="break-all font-medium">@if ($source->url)<a class="link" href="{{ $source->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $source->label }}</a>@else{{ $source->label }}@endif</p>
                        <p class="text-sm text-slate-600">{{ ucfirst(str_replace('_', ' ', $source->type)) }} · {{ $source->facts_count }} fact(s)@if ($source->fetched_at) · {{ $source->fetched_at->diffForHumans() }}@endif</p>
                    </div>
                    <span class="{{ ['read' => 'badge-green', 'blocked' => 'badge-amber', 'manual' => 'badge-amber', 'failed' => 'badge-red'][$source->status] ?? 'badge-gray' }}">{{ ['read' => 'Read', 'blocked' => 'Blocked', 'manual' => 'Needs your input', 'failed' => 'Failed', 'pending' => 'Not read yet'][$source->status] ?? $source->status }}</span>
                </div>
                @if ($source->status_message)<p class="mt-2 text-sm">{{ $source->status_message }}</p>@endif

                @if (($source->facts_count > 0 && ! in_array($source->type, ['user_form', 'user_input'], true)) || $source->match_status !== 'matched' && $source->status === 'read')
                    <div class="mt-3 rounded-lg border border-slate-200 p-3 text-sm">
                        <p><strong>Business described:</strong> {{ $source->identity['name'] ?? 'name not found' }}@if (! empty($source->identity['address'])), {{ $source->identity['address'] }}@elseif (! empty($source->identity['city'])), {{ $source->identity['city'] }}@endif @if (! empty($source->identity['phone'])) · {{ $source->identity['phone'] }}@endif</p>
                        <p class="text-slate-600">Same as yours: {{ implode(', ', $source->match_details['matched'] ?? []) ?: 'nothing verified' }}. Different: {{ implode(', ', $source->match_details['differing'] ?? []) ?: 'nothing found' }}.</p>
                        <p class="mt-1">Status: <strong>{{ ['matched' => 'treated as your business', 'needs_confirmation' => 'waiting for your decision', 'rejected' => 'a different business (not used)'][$source->match_status] }}</strong></p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (['matched' => 'Yes, this is my business', 'rejected' => 'No, different business'] as $value => $label)
                                <form method="POST" action="{{ route('sources.match', [$project, $source]) }}">@csrf<input type="hidden" name="decision" value="{{ $value }}"><button class="btn-secondary" @disabled($source->match_status === $value)>{{ $label }}</button></form>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (in_array($source->type, ['website', 'social', 'google_listing'], true) && $source->status !== 'pending')
                    <details class="mt-3"><summary class="cursor-pointer text-sm font-medium">Paste details from this page myself</summary>
                        <form method="POST" action="{{ route('sources.paste', [$project, $source]) }}" class="mt-2" data-loading="Reading your pasted text…">@csrf
                            <label class="label" for="paste-{{ $source->id }}">Text you copied from this page</label>
                            <textarea class="input" id="paste-{{ $source->id }}" name="content" rows="5" maxlength="15000" required></textarea>
                            <p class="help">Facts are labelled as pasted by you from this link. The text is sent to Gemini if configured. Without AI, add facts one at a time on the next step.</p>
                            <button class="btn-secondary mt-2">Process text</button>
                        </form>
                    </details>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-6"><a class="btn-primary" href="{{ route('facts.index', $project) }}">Continue to fact review</a></div>
</div>
@endsection
