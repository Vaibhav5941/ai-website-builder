@extends('layouts.app')
@section('content')
<section class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-4 py-16 text-center sm:py-24">
        <h1 class="mx-auto max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">Your Business. Your Story. Your Website.</h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-600">Share your details, files and links. The app collects facts and shows where each came from. You approve them, then AI writes the website around them.</p>
        <a href="{{ auth()->check() ? route('projects.create') : route('register') }}" class="btn-primary mt-8 px-6 py-3 text-base">Build My Website</a>
    </div>
</section>

<section id="how" class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="text-2xl font-bold text-slate-900">Three steps</h2>
    <ol class="mt-6 grid gap-4 md:grid-cols-3">
        @foreach (['Share your business information.' => 'Fill in a short form and upload PDFs, price lists and photos.',
                   'AI researches and creates your website.' => 'Readable sources are checked. Blocked ones are reported so you can paste the details.',
                   'Edit, preview, and publish.' => 'Change any text, check phone and desktop views, then publish when you are ready.'] as $title => $text)
            <li class="card"><span class="step-number step-number-lg">{{ $loop->iteration }}</span><h3 class="mt-3 font-semibold">{{ $title }}</h3><p class="mt-1 text-sm text-slate-600">{{ $text }}</p></li>
        @endforeach
    </ol>
</section>

<section class="border-y border-slate-200 bg-white">
    <div class="mx-auto grid max-w-6xl gap-4 px-4 py-14 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['Facts with sources' => 'See the file or link behind every extracted fact.',
                   'You settle conflicts' => 'Two phone numbers? The app asks you instead of guessing.',
                   'Section-by-section AI' => 'Regenerate one section and review it before it replaces anything.',
                   'Publish on your terms' => 'Publish, unpublish, and republish after edits.'] as $title => $text)
            <div class="card"><h3 class="font-semibold">{{ $title }}</h3><p class="mt-1 text-sm text-slate-600">{{ $text }}</p></div>
        @endforeach
    </div>
</section>

<section id="examples" class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="text-2xl font-bold text-slate-900">Example layouts</h2>
    <p class="mt-1 text-sm text-slate-600">Illustrations of design styles using made-up names. They are not real businesses or customers.</p>
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        @foreach ([['Example Kitchen', 'Restaurant · Classic', 'from-orange-900 to-orange-700', 'font-serif'],
                   ['Example Studio', 'Salon · Elegant', 'from-pink-950 to-pink-800', 'font-serif'],
                   ['Example Repairs', 'Local service · Modern', 'from-sky-950 to-sky-800', 'font-sans']] as [$name, $type, $colour, $font])
            <figure class="card overflow-hidden !p-0">
                <div class="bg-gradient-to-br {{ $colour }} {{ $font }} px-6 py-10 text-white" aria-hidden="true">
                    <p class="text-2xl font-semibold">{{ $name }}</p><div class="mt-4 h-2 w-3/4 rounded bg-white/50"></div><div class="mt-2 h-2 w-1/2 rounded bg-white/40"></div><div class="mt-6 h-8 w-28 rounded-full bg-white"></div>
                </div>
                <div class="grid grid-cols-3 gap-2 p-4" aria-hidden="true">@for ($i = 0; $i < 3; $i++)<div class="h-14 rounded bg-slate-100"></div>@endfor</div>
                <figcaption class="border-t border-slate-100 px-4 py-3 text-sm font-medium">Illustrative example: {{ $type }}</figcaption>
            </figure>
        @endforeach
    </div>
</section>
@endsection
