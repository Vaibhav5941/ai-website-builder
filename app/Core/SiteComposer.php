<?php

namespace App\Core;

/**
 * Builds website sections. Facts are placed here from approved data only; AI output
 * can influence nothing but whitelisted copy fields that pass GroundingGuard.
 */
final class SiteComposer
{
    /**
     * @param  array<int,array{fact_key:string,item_label:?string,value:string}>  $facts  approved facts only
     * @param  array{name:string,city:string,category:string}  $business
     * @return array<int,array{type:string,content:array}> ordered sections with safe default copy
     */
    public static function skeleton(array $business, array $facts, bool $hasPhotos): array
    {
        $by = [];
        foreach ($facts as $fact) {
            $by[$fact['fact_key']][] = $fact;
        }
        $one = fn (string $k) => $by[$k][0]['value'] ?? '';
        $name = $business['name'];
        $category = $business['category'];

        $prices = [];
        foreach ($by['price'] ?? [] as $p) {
            $prices[FactNormalizer::text((string) $p['item_label'])] = $p;
        }

        $sections = [];
        $add = function (string $type, array $content) use (&$sections) {
            $sections[] = ['type' => $type, 'content' => SectionSchema::sanitize($type, $content)];
        };

        $canContact = $one('phone') !== '' || $one('email') !== '' || $one('address') !== '';
        $add('hero', ['headline' => $name, 'subheadline' => $business['city'] !== '' ? "Visit $name in {$business['city']}." : '',
            'cta_label' => $canContact ? 'Contact us' : '']);

        $about = trim($one('description')."\n\n".$one('history'));
        if ($about !== '') {
            $add('about', ['heading' => "About $name", 'body' => $about]);
        }

        if (! empty($by['service'])) {
            $add('services', ['heading' => SiteTheme::servicesHeading($category), 'intro' => '',
                'items' => array_map(fn ($f) => ['name' => $f['value'], 'description' => ''], $by['service'])]);
        }

        $priced = [];
        foreach ($by['product'] ?? [] as $product) {
            $k = FactNormalizer::text($product['value']);
            $priced[$k] = ['name' => $product['value'], 'price' => $prices[$k]['value'] ?? '', 'description' => ''];
        }
        foreach ($prices as $k => $price) {
            $priced[$k] = ['name' => $price['item_label'], 'price' => $price['value'], 'description' => ''];
        }
        if ($priced !== []) {
            $add('pricing', ['heading' => SiteTheme::pricingHeading($category), 'intro' => '', 'items' => array_values($priced)]);
        }

        if ($hasPhotos) {
            $add('gallery', ['heading' => 'Gallery']);
        }
        if (! empty($by['highlight'])) {
            $add('why_us', ['heading' => "Why choose $name",
                'items' => array_map(fn ($f) => ['title' => $f['value'], 'text' => ''], $by['highlight'])]);
        }
        if (! empty($by['testimonial'])) {
            $add('testimonials', ['heading' => 'What customers have said',
                'items' => array_map(fn ($f) => ['quote' => $f['value'], 'author' => ''], $by['testimonial'])]);
        }
        if ($canContact) {
            $add('contact', ['heading' => 'Find and contact us', 'intro' => '', 'phone' => $one('phone'),
                'email' => $one('email'), 'address' => $one('address')]);
        }
        if ($one('hours') !== '') {
            $add('hours', ['heading' => 'Business hours', 'body' => $one('hours')]);
        }
        if ($canContact) {
            $add('cta', ['heading' => 'Get in touch', 'text' => "Contact $name to ask a question.", 'button_label' => 'Contact us']);
        }
        $add('footer', ['tagline' => trim($name.($business['city'] !== '' ? ', '.$business['city'] : ''))]);

        return $sections;
    }

    /**
     * Merges AI copy into a section. Rejected or missing fields keep their previous value.
     *
     * @return array{content:array, rejected:array<int,string>, applied:int}
     */
    public static function applyCopy(string $type, array $base, mixed $ai, string $corpus): array
    {
        $rejected = [];
        $applied = 0;
        $ai = is_array($ai) ? $ai : [];
        $schema = SectionSchema::SECTIONS[$type];

        $accept = function (mixed $value, int $max, string $where) use ($corpus, &$rejected, &$applied): ?string {
            if (! is_string($value) || trim($value) === '') {
                return null;
            }
            $value = trim($value);
            $problems = mb_strlen($value) > $max ? ['too long'] : GroundingGuard::violations($value, $corpus);
            if ($problems !== []) {
                $rejected[] = "$where: ".implode('; ', $problems);

                return null;
            }
            $applied++;

            return $value;
        };

        foreach ($schema['ai'] as $field) {
            $value = $accept($ai[$field] ?? null, $schema['text'][$field], $schema['label'].' '.str_replace('_', ' ', $field));
            if ($value !== null) {
                $base[$field] = $value;
            }
        }

        // For lists, AI may only describe items that already exist; it cannot add, rename or reprice them.
        $textField = ['services' => ['name', 'description'], 'pricing' => ['name', 'description'], 'why_us' => ['title', 'text']][$type] ?? null;
        if ($textField && is_array($ai['items'] ?? null)) {
            [$idField, $copyField] = $textField;
            foreach ($ai['items'] as $item) {
                if (! is_array($item) || ! is_string($item[$idField] ?? null)) {
                    continue;
                }
                foreach ($base['items'] ?? [] as $i => $existing) {
                    if (FactNormalizer::text($existing[$idField]) === FactNormalizer::text($item[$idField])) {
                        $value = $accept($item[$copyField] ?? null, $schema['items'][$copyField], $schema['label'].' "'.$existing[$idField].'"');
                        if ($value !== null) {
                            $base['items'][$i][$copyField] = $value;
                        }
                    }
                }
            }
        }

        return ['content' => $base, 'rejected' => $rejected, 'applied' => $applied];
    }

    /**
     * Values that must not be published: the owner rejected them and nothing approved says the same.
     *
     * @param  array<int,array{fact_key:string,value:string}>  $rejectedFacts
     * @param  array<int,array{fact_key:string,value:string}>  $approvedFacts
     * @return array<int,string>
     */
    public static function rejectedValuesInUse(array $sections, array $rejectedFacts, array $approvedFacts): array
    {
        $approved = [];
        foreach ($approvedFacts as $f) {
            $approved[$f['fact_key'].'|'.FactNormalizer::value($f['fact_key'], $f['value'])] = true;
        }
        $used = [];
        foreach ($sections as $s) {
            $c = $s['content'];
            if ($s['type'] === 'contact') {
                foreach (['phone', 'email', 'address'] as $k) {
                    $used[] = [$k, $c[$k] ?? ''];
                }
            }
            if ($s['type'] === 'hours') {
                $used[] = ['hours', $c['body'] ?? ''];
            }
            foreach ($c['items'] ?? [] as $item) {
                match ($s['type']) {
                    'pricing' => array_push($used, ['price', $item['price'] ?? ''], ['product', $item['name'] ?? '']),
                    'services' => $used[] = ['service', $item['name'] ?? ''],
                    'testimonials' => $used[] = ['testimonial', $item['quote'] ?? ''],
                    'why_us' => $used[] = ['highlight', $item['title'] ?? ''],
                    default => null,
                };
            }
        }
        $bad = [];
        foreach ($rejectedFacts as $f) {
            $norm = FactNormalizer::value($f['fact_key'], $f['value']);
            if (isset($approved[$f['fact_key'].'|'.$norm])) {
                continue;
            }
            foreach ($used as [$key, $value]) {
                if ($key === $f['fact_key'] && $value !== '' && FactNormalizer::value($key, $value) === $norm) {
                    $bad[] = FactCatalog::label($key).': '.$value;
                }
            }
        }

        return array_values(array_unique($bad));
    }
}
