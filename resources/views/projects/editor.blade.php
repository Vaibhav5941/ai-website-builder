@extends('layouts.app')
@section('title', 'Editor')
@section('content')
@php use App\Core\SectionSchema; use App\Core\SiteTheme; @endphp
<div class="mx-auto max-w-7xl px-4 py-8">
    @include('partials.project-header', ['step' => 'editor.show'])
    <p class="mb-4 text-sm text-slate-600">Nothing saves automatically. Use each Save button; the preview updates after saving. Anything you type here is your own statement, so make sure it is true.</p>
    <div class="grid gap-5 lg:grid-cols-[26rem_1fr]">
        <div class="space-y-3">
            <details class="panel">
                <summary>Design and page settings</summary>
                <form method="POST" action="{{ route('editor.theme', $project) }}" class="space-y-3 p-4" data-dirty>@csrf @method('PUT')
                    <div><label class="label" for="theme_style">Style</label><select class="input" id="theme_style" name="theme_style">@foreach (SiteTheme::STYLES as $k => $v)<option value="{{ $k }}" @selected($project->theme_style === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label" for="palette">Colour palette</label><select class="input" id="palette" name="palette">@foreach (SiteTheme::PALETTES as $k => $v)<option value="{{ $k }}" @selected($project->palette === $k)>{{ ucfirst($k) }}</option>@endforeach</select></div>
                    <div><label class="label" for="title">Page title</label><input class="input" id="title" name="title" maxlength="150" required value="{{ $page->title }}"></div>
                    <div><label class="label" for="meta_description">Search description</label><textarea class="input" id="meta_description" name="meta_description" maxlength="300" rows="2">{{ $page->meta_description }}</textarea></div>
                    <div class="flex items-center gap-3"><button class="btn-primary">Save</button><span class="save-state" data-state aria-live="polite">Saved</span></div>
                </form>
            </details>

            @foreach ($sections as $section)
                @php $definition = SectionSchema::SECTIONS[$section->type]; $proposal = $proposals->get($section->id); @endphp
                <details class="panel" id="section-{{ $section->id }}" @if ((int) request('open') === $section->id) open @endif>
                    <summary>{{ $definition['label'] }} @unless ($section->is_visible)<span class="badge-gray">Hidden</span>@endunless @if ($proposal)<span class="badge-amber">New version to review</span>@endif</summary>
                    <div class="space-y-4 p-4">
                        @if ($proposal)
                            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm">
                                <p class="font-semibold">Proposed new version</p>
                                @foreach ($definition['text'] as $field => $max)
                                    @if (($proposal->payload['content'][$field] ?? '') !== ($proposal->payload['base'][$field] ?? ''))
                                        <p class="mt-2 font-medium">{{ ucfirst(str_replace('_', ' ', $field)) }}</p><p class="text-slate-600 line-through">{{ $proposal->payload['base'][$field] ?? '' }}</p><p class="whitespace-pre-line">{{ $proposal->payload['content'][$field] }}</p>
                                    @endif
                                @endforeach
                                @foreach ($proposal->payload['content']['items'] ?? [] as $i => $item)
                                    @if ($item !== ($proposal->payload['base']['items'][$i] ?? null))<p class="mt-2">{{ implode(' · ', array_filter($item)) }}</p>@endif
                                @endforeach
                                <form method="POST" action="{{ route('versions.decide', [$project, $proposal]) }}" class="mt-3 flex gap-2">@csrf<button class="btn-primary" name="decision" value="accept">Accept and save</button><button class="btn-secondary" name="decision" value="discard">Discard</button></form>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('sections.update', [$project, $section]) }}" class="space-y-3" data-dirty>@csrf @method('PUT')
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_visible" value="1" @checked($section->is_visible)> Show on website</label>
                            @foreach ($definition['text'] as $field => $max)
                                <div><label class="label" for="f-{{ $section->id }}-{{ $field }}">{{ ucfirst(str_replace('_', ' ', $field)) }}</label>
                                    @if ($max > 200)<textarea class="input" id="f-{{ $section->id }}-{{ $field }}" name="content[{{ $field }}]" rows="3" maxlength="{{ $max }}">{{ $section->content[$field] ?? '' }}</textarea>
                                    @else<input class="input" id="f-{{ $section->id }}-{{ $field }}" name="content[{{ $field }}]" maxlength="{{ $max }}" value="{{ $section->content[$field] ?? '' }}">@endif
                                </div>
                            @endforeach
                            @if ($definition['items'])
                                <div x-data="itemList(@js($section->content['items'] ?? []), @js(array_keys($definition['items'])))" class="space-y-2">
                                    <template x-for="(item, index) in items" :key="item._key">
                                        <fieldset class="rounded-lg border border-slate-200 p-3">
                                            <legend class="px-1 text-sm font-medium" x-text="`Item ${index + 1}`"></legend>
                                            @foreach ($definition['items'] as $field => $max)
                                                <label class="block text-sm"><span class="label">{{ ucfirst($field) }}</span><input class="input" maxlength="{{ $max }}" x-model="item.{{ $field }}" :name="`content[items][${index}][{{ $field }}]`"></label>
                                            @endforeach
                                            <button type="button" class="btn-danger-quiet mt-2" @click="remove(index, $el)">Remove item</button>
                                        </fieldset>
                                    </template>
                                    <button type="button" class="btn-secondary" @click="add($el)">Add item</button>
                                </div>
                            @endif
                            @if (in_array($section->type, ['hero', 'about'], true))
                                <div><label class="label" for="img-{{ $section->id }}">Image</label><select class="input" id="img-{{ $section->id }}" name="image_file_id"><option value="">No image</option>@foreach ($photos as $photo)<option value="{{ $photo->id }}" @selected($section->image_file_id === $photo->id)>{{ $photo->alt_text ?: $photo->original_name }}</option>@endforeach</select>
                                    <p class="help"><a class="link" href="{{ route('files.index', $project) }}">Upload or select photos on the Files step.</a></p></div>
                            @endif
                            @if ($section->type === 'gallery')<p class="help">Shows every photo ticked “Use on website” on the <a class="link" href="{{ route('files.index', $project) }}">Files step</a>.</p>@endif
                            <div class="flex items-center gap-3"><button class="btn-primary">Save section</button><span class="save-state" data-state aria-live="polite">Saved</span></div>
                        </form>

                        @if ($definition['ai'])
                            <form method="POST" action="{{ route('sections.regenerate', [$project, $section]) }}" class="border-t border-slate-100 pt-3" data-loading="AI is rewriting this section…">@csrf
                                <label class="label" for="g-{{ $section->id }}">Tone note (optional)</label><input class="input" id="g-{{ $section->id }}" name="guidance" maxlength="300">
                                <button class="btn-secondary mt-2">Regenerate with AI</button>
                            </form>
                        @endif

                        <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                            @foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label)
                                <form method="POST" action="{{ route('sections.move', [$project, $section]) }}">@csrf<input type="hidden" name="direction" value="{{ $direction }}"><button class="btn-secondary" @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)>{{ $label }}</button></form>
                            @endforeach
                            <form method="POST" action="{{ route('sections.destroy', [$project, $section]) }}" data-confirm="Remove the {{ $definition['label'] }} section and its text?">@csrf @method('DELETE')<button class="btn-danger-quiet">Remove section</button></form>
                        </div>
                    </div>
                </details>
            @endforeach

            @if ($addable)
                <form method="POST" action="{{ route('sections.store', $project) }}" class="card flex items-end gap-2 !p-4">@csrf
                    <div class="flex-1"><label class="label" for="type">Add a section</label><select class="input" id="type" name="type">@foreach ($addable as $k => $v)<option value="{{ $k }}">{{ $v['label'] }}</option>@endforeach</select></div>
                    <button class="btn-secondary">Add</button>
                </form>
            @endif
        </div>
        <div class="min-w-0">
            <div class="sticky top-4">
                <div class="mb-2 flex items-center justify-between"><h2 class="font-semibold">Draft preview</h2><a class="btn-primary" href="{{ route('preview.show', $project) }}">Full preview and publish</a></div>
                <iframe src="{{ route('preview.frame', $project) }}" title="Draft website preview" class="h-[75vh] w-full rounded-xl border border-slate-300 bg-white" sandbox="allow-same-origin"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection
