@php
    use App\Core\SiteTheme;
    [$accent, $accentDark, $bg, $soft, $ink] = SiteTheme::PALETTES[$site['palette']] ?? SiteTheme::PALETTES['forest'];
    $style = array_key_exists($site['style'], SiteTheme::STYLES) ? $site['style'] : 'modern';
    $category = array_key_exists($site['category'], SiteTheme::CATEGORIES) ? $site['category'] : 'other';
    $byType = array_column($site['sections'], 'content', 'type');
    $contactHref = function () use ($byType) {
        $c = $byType['contact'] ?? [];
        $phone = preg_replace('/[^0-9+]/', '', $c['phone'] ?? '');
        if ($phone !== '') return 'tel:'.$phone;
        if (filter_var($c['email'] ?? '', FILTER_VALIDATE_EMAIL)) return 'mailto:'.$c['email'];
        return isset($byType['contact']) ? '#contact' : null;
    };
    $buttonHref = isset($byType['contact']) ? '#contact' : null;
    $labels = ['about' => 'About', 'services' => $category === 'restaurant' ? 'Our food' : 'Services', 'pricing' => $category === 'restaurant' ? 'Menu' : 'Prices', 'gallery' => 'Gallery', 'contact' => 'Contact'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $site['title'] }}</title>
    @if ($site['meta_description'])<meta name="description" content="{{ $site['meta_description'] }}">@endif
    @if ($isPreview)<meta name="robots" content="noindex">@endif
    @vite('resources/css/site.css')
</head>
<body class="style-{{ $style }} cat-{{ $category }}" style="--accent: {{ $accent }}; --accent-dark: {{ $accentDark }}; --bg: {{ $bg }}; --soft: {{ $soft }}; --ink: {{ $ink }};">
<header class="top">
    <span class="brand">{{ $site['business_name'] }}</span>
    <nav aria-label="Sections">@foreach ($site['sections'] as $s)@if (isset($labels[$s['type']]))<a href="#{{ $s['type'] }}">{{ $labels[$s['type']] }}</a>@endif @endforeach</nav>
</header>
<main>
@foreach ($site['sections'] as $section)
    @php $c = $section['content']; $image = $section['image_id'] ?? null; $alt = collect($site['photos'])->firstWhere('id', $image)['alt'] ?? ''; @endphp
    @continue($section['type'] === 'footer')
    @switch($section['type'])
        @case('hero')
            <section id="hero" class="hero {{ $image ? 'has-image' : '' }}">
                <div class="wrap">
                    <div><h1>{{ $c['headline'] ?: $site['business_name'] }}</h1>
                        @if ($c['subheadline'])<p class="lead">{{ $c['subheadline'] }}</p>@endif
                        @if ($c['cta_label'] && $buttonHref)<a class="button" href="{{ $buttonHref }}">{{ $c['cta_label'] }}</a>@endif
                    </div>
                    @if ($image)<img src="{{ $photoUrl($image) }}" alt="{{ $alt }}">@endif
                </div>
            </section>
            @break
        @case('about')
            <section id="about" class="band"><div class="wrap {{ $image ? 'split' : 'narrow' }}"><div><h2>{{ $c['heading'] }}</h2><p class="pre">{{ $c['body'] }}</p></div>@if ($image)<img src="{{ $photoUrl($image) }}" alt="{{ $alt }}" loading="lazy">@endif</div></section>
            @break
        @case('services')
        @case('why_us')
            <section id="{{ $section['type'] }}" class="band"><div class="wrap"><h2>{{ $c['heading'] }}</h2>@if (! empty($c['intro']))<p class="intro">{{ $c['intro'] }}</p>@endif
                <ul class="cards">@foreach ($c['items'] ?? [] as $item)<li><h3>{{ $item['name'] ?? $item['title'] }}</h3>@if ($item['description'] ?? $item['text'] ?? '')<p>{{ $item['description'] ?? $item['text'] }}</p>@endif</li>@endforeach</ul></div></section>
            @break
        @case('pricing')
            <section id="pricing" class="band"><div class="wrap"><h2>{{ $c['heading'] }}</h2>@if ($c['intro'])<p class="intro">{{ $c['intro'] }}</p>@endif
                <ul class="prices">@foreach ($c['items'] ?? [] as $item)<li><div><h3>{{ $item['name'] }}</h3>@if ($item['description'])<p>{{ $item['description'] }}</p>@endif</div>@if ($item['price'])<span class="price">{{ $item['price'] }}</span>@endif</li>@endforeach</ul></div></section>
            @break
        @case('gallery')
            @if ($site['photos'])
                <section id="gallery" class="band"><div class="wrap"><h2>{{ $c['heading'] }}</h2><div class="gallery">@foreach ($site['photos'] as $photo)<img src="{{ $photoUrl($photo['id']) }}" alt="{{ $photo['alt'] }}" loading="lazy">@endforeach</div></div></section>
            @endif
            @break
        @case('testimonials')
            <section id="testimonials" class="band"><div class="wrap"><h2>{{ $c['heading'] }}</h2><div class="quotes">@foreach ($c['items'] ?? [] as $item)@if ($item['quote'])<figure><blockquote>{{ $item['quote'] }}</blockquote>@if ($item['author'])<figcaption>{{ $item['author'] }}</figcaption>@endif</figure>@endif @endforeach</div></div></section>
            @break
        @case('contact')
            <section id="contact" class="band"><div class="wrap narrow"><h2>{{ $c['heading'] }}</h2>@if ($c['intro'])<p class="intro">{{ $c['intro'] }}</p>@endif
                <dl class="contact">
                    @if ($c['phone'])<dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $c['phone']) }}" target="_blank" rel="noopener">{{ $c['phone'] }}</a></dd>@endif
                    @if ($c['email'])<dt>Email</dt><dd>@if (filter_var($c['email'], FILTER_VALIDATE_EMAIL))<a href="mailto:{{ $c['email'] }}" target="_blank" rel="noopener">{{ $c['email'] }}</a>@else{{ $c['email'] }}@endif</dd>@endif
                    @if ($c['address'])<dt>Address</dt><dd>{{ $c['address'] }}<br><a href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($c['address']) }}" target="_blank" rel="noopener noreferrer">Search this address on a map</a></dd>@endif
                </dl></div></section>
            @break
        @case('hours')
            @if ($c['body'])<section id="hours" class="band"><div class="wrap narrow"><h2>{{ $c['heading'] }}</h2><p class="pre">{{ $c['body'] }}</p></div></section>@endif
            @break
        @case('cta')
            <section id="cta" class="cta"><div class="wrap narrow"><h2>{{ $c['heading'] }}</h2>@if ($c['text'])<p>{{ $c['text'] }}</p>@endif
                @if ($c['button_label'] && $contactHref())<a class="button" href="{{ $contactHref() }}" @unless (str_starts_with($contactHref(), '#')) target="_blank" rel="noopener" @endunless>{{ $c['button_label'] }}</a>@endif</div></section>
            @break
    @endswitch
@endforeach
</main>
@if (isset($byType['footer']))<footer class="bottom">@if ($byType['footer']['tagline'])<p>{{ $byType['footer']['tagline'] }}</p>@endif<p>© {{ date('Y') }} {{ $site['business_name'] }}</p></footer>@endif
</body>
</html>
