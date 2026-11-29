@extends('layouts.app')
@section('title', $project ? 'Business details' : 'New website')
@section('content')
@php $p = $project?->profile; @endphp
<div class="mx-auto max-w-3xl px-4 py-8">
    @if ($project)
        @include('partials.project-header', ['step' => 'projects.edit'])
    @else
        <h1 class="mb-1 text-2xl font-bold">Tell us about your business</h1>
        <p class="mb-5 text-slate-600">Step 1 of 7. Only the name, city and category are required. Leave anything you are unsure of blank.</p>
        @include('partials.errors')
    @endif
    <form method="POST" action="{{ $project ? route('projects.update', $project) : route('projects.store') }}" class="space-y-5" data-dirty>
        @csrf @if ($project) @method('PUT') @endif
        <fieldset class="card grid gap-4 sm:grid-cols-2"><legend class="legend">Basics</legend>
            <div><label class="label" for="name">Business name *</label><input class="input" id="name" name="name" maxlength="150" required value="{{ old('name', $project?->name) }}"></div>
            <div><label class="label" for="city">City or location *</label><input class="input" id="city" name="city" maxlength="100" required value="{{ old('city', $p?->city) }}"></div>
            <div><label class="label" for="category">Category *</label>
                <select class="input" id="category" name="category">@foreach (\App\Core\SiteTheme::CATEGORIES as $key => $label)<option value="{{ $key }}" @selected(old('category', $p?->category) === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="label" for="description">Description</label><textarea class="input" id="description" name="description" rows="3" maxlength="1000">{{ old('description', $p?->description) }}</textarea><p class="help">Only state things that are true. This text can appear on your website.</p></div>
        </fieldset>
        <fieldset class="card grid gap-4 sm:grid-cols-2"><legend class="legend">Contact (optional)</legend>
            <div><label class="label" for="phone">Phone</label><input class="input" id="phone" name="phone" type="tel" value="{{ old('phone', $p?->phone) }}"></div>
            <div><label class="label" for="email">Business email</label><input class="input" id="email" name="email" type="email" value="{{ old('email', $p?->email) }}"></div>
            <div class="sm:col-span-2"><label class="label" for="address">Address</label><input class="input" id="address" name="address" maxlength="300" value="{{ old('address', $p?->address) }}"></div>
        </fieldset>
        <fieldset class="card grid gap-4"><legend class="legend">Links (optional)</legend>
            <div><label class="label" for="website_url">Existing website</label><input class="input" id="website_url" name="website_url" type="url" placeholder="https://" value="{{ old('website_url', $p?->website_url) }}"></div>
            <div><label class="label" for="google_listing_url">Google Business listing link</label><input class="input" id="google_listing_url" name="google_listing_url" type="url" placeholder="https://" value="{{ old('google_listing_url', $p?->google_listing_url) }}"></div>
            <div><label class="label" for="social_links_text">Social media links, one per line</label><textarea class="input" id="social_links_text" name="social_links_text" rows="3">{{ old('social_links_text', implode("\n", $p?->social_links ?? [])) }}</textarea></div>
        </fieldset>
        <div class="flex flex-wrap items-center gap-3">
            @if ($project)
                <button class="btn-secondary" name="action" value="save">Save draft</button>
                <button class="btn-primary" name="action" value="continue">Save and continue</button>
                <span class="save-state" data-state aria-live="polite">All changes saved</span>
            @else
                <button class="btn-primary">Save draft and continue</button>
            @endif
        </div>
    </form>
</div>
@endsection
