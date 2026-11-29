@extends('layouts.app')
@section('title', 'Review facts')
@section('content')
@php use App\Core\FactCatalog; @endphp
<div class="mx-auto max-w-5xl px-4 py-8">
    @include('partials.project-header', ['step' => 'facts.index'])

    @if ($unmatched)<div class="alert-warn">{{ $unmatched }} source(s) may describe another business. <a class="link" href="{{ route('research.index', $project) }}">Decide on the Research page.</a></div>@endif

    @if ($conflicts->isNotEmpty())
        <section aria-labelledby="conflicts-title" class="mb-8">
            <h2 id="conflicts-title" class="text-lg font-semibold">Conflicting information ({{ $conflicts->count() }})</h2>
            <p class="text-sm text-slate-600">These are left off your website and publishing is blocked until you choose.</p>
            @foreach ($conflicts as $conflict)
                <form method="POST" action="{{ route('conflicts.resolve', [$project, $conflict]) }}" class="card mt-3 border-amber-300">
                    @csrf
                    <fieldset><legend class="font-semibold">{{ FactCatalog::label($conflict->fact_key) }}@if ($conflict->item_label): {{ $conflict->item_label }}@endif</legend>
                        @foreach ($conflictFacts[$conflict->group_key] ?? [] as $fact)
                            <label class="mt-2 flex gap-3 rounded-lg border border-slate-200 p-3">
                                <input type="radio" name="choice" value="{{ $fact->id }}" required>
                                <span class="min-w-0"><span class="block font-medium">Source {{ chr(65 + min($loop->index, 25)) }}: {{ $fact->value }}</span>
                                    <span class="block break-all text-sm text-slate-600">@if ($fact->source->url)<a class="link" href="{{ $fact->source->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $fact->source->url }}</a>@else{{ $fact->source_ref }}@endif · {{ $fact->confidence }} confidence</span></span>
                            </label>
                        @endforeach
                        <label class="mt-2 flex items-center gap-3 rounded-lg border border-slate-200 p-3">
                            <input type="radio" name="choice" value="custom" required><span>A different value:</span>
                            <input class="input" name="custom_value" maxlength="1000" aria-label="Different value">
                        </label>
                    </fieldset>
                    <button class="btn-primary mt-3">Confirm my choice</button>
                </form>
            @endforeach
        </section>
    @endif

    @if ($missing)
        <div class="card mb-6"><h2 class="font-semibold">Missing information</h2><p class="text-sm text-slate-600">Add what you know below. Anything left out stays off the website.</p><ul class="mt-2 list-disc pl-5 text-sm">@foreach ($missing as $item)<li>{{ $item }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('facts.store', $project) }}" class="card mb-6 grid gap-3 sm:grid-cols-2" x-data="{ key: @js(old('fact_key', 'service')) }">
        @csrf
        <h2 class="font-semibold sm:col-span-2">Add a fact yourself</h2>
        <div><label class="label" for="fact_key">Type</label><select class="input" id="fact_key" name="fact_key" x-model="key">@foreach (FactCatalog::TYPES as $key => [$label])<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
        <div x-show="key === 'price'" x-cloak><label class="label" for="item_label">Item this price is for</label><input class="input" id="item_label" name="item_label" maxlength="150" value="{{ old('item_label') }}"></div>
        <div class="sm:col-span-2"><label class="label" for="value">Value</label><textarea class="input" id="value" name="value" rows="2" maxlength="1000" required>{{ old('value') }}</textarea></div>
        <div><button class="btn-secondary">Add fact</button></div>
    </form>

    <h2 class="text-lg font-semibold">All facts</h2>
    <p class="text-sm text-slate-600">Only <strong>approved</strong> facts reach your website. Check low-confidence facts against the original.</p>
    <form id="bulk" method="POST" action="{{ route('facts.bulk', $project) }}" class="mt-3 flex flex-wrap gap-2">
        @csrf
        <button type="button" class="btn-secondary" data-select-pending>Select all pending</button>
        <button class="btn-primary" name="status" value="confirmed">Approve selected</button>
        <button class="btn-secondary" name="status" value="rejected">Reject selected</button>
    </form>
    <ul class="mt-3 space-y-2">
        @forelse ($facts as $fact)
            @php
                $untrusted = $fact->source->match_status !== 'matched';
                $isHeld = in_array($fact->group_key, $held, true) && $fact->status !== 'rejected' && ! $untrusted;
                [$badge, $text] = match (true) {
                    $untrusted => ['badge-gray', 'Not used: business unconfirmed'],
                    $isHeld => ['badge-amber', 'In conflict'],
                    $fact->status === 'confirmed' => ['badge-green', 'Approved'],
                    $fact->status === 'rejected' => ['badge-red', 'Rejected'],
                    default => ['badge-amber', 'Needs your confirmation'],
                };
            @endphp
            <li class="card flex flex-wrap items-start gap-3 !p-4">
                <input type="checkbox" form="bulk" name="ids[]" value="{{ $fact->id }}" class="mt-1" data-status="{{ $untrusted || $isHeld ? 'held' : $fact->status }}" aria-label="Select {{ FactCatalog::label($fact->fact_key) }}: {{ $fact->value }}">
                <div class="min-w-0 flex-1">
                    <p><span class="text-sm font-semibold text-slate-600">{{ FactCatalog::label($fact->fact_key) }}@if ($fact->item_label) ({{ $fact->item_label }})@endif</span><br><span class="whitespace-pre-line break-words">{{ $fact->value }}</span></p>
                    <p class="mt-1 break-all text-xs text-slate-600">
                        {{ ['user_form' => 'You provided this', 'user_input' => 'You provided this', 'upload' => 'Uploaded file', 'website' => 'Website', 'social' => 'Social page', 'google_listing' => 'Google listing'][$fact->source_type] ?? $fact->source_type }}:
                        {{ $fact->source_ref }} · {{ $fact->confidence }} confidence · {{ $fact->extracted_at->format('d M Y') }}
                    </p>
                    @if ($fact->evidence)<p class="mt-1 break-words text-xs text-slate-600">Evidence: “{{ $fact->evidence }}”</p>@endif
                </div>
                <span class="{{ $badge }}">{{ $text }}</span>
                @unless ($untrusted || $isHeld)
                    <div class="flex gap-2">
                        @foreach (['confirmed' => 'Approve', 'rejected' => 'Reject'] as $status => $label)
                            @if ($fact->status !== $status)
                                <form method="POST" action="{{ route('facts.update', [$project, $fact]) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><button class="btn-secondary">{{ $label }}</button></form>
                            @endif
                        @endforeach
                    </div>
                @endunless
            </li>
        @empty
            <li class="card text-slate-600">No facts yet. Run research or add facts above.</li>
        @endforelse
    </ul>
    <div class="mt-6"><a class="btn-primary" href="{{ route('generate.create', $project) }}">Continue to generate</a></div>
</div>
@endsection
