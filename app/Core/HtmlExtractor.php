<?php

namespace App\Core;

use DOMDocument;
use DOMXPath;

/**
 * Deterministic (non-AI) reading of a public web page.
 */
final class HtmlExtractor
{
    private const BUSINESS_TYPES = '/business|restaurant|store|shop|salon|organization|dentist|clinic|hotel|cafe|bakery|service|professional/i';

    /**
     * @return array{title:string, text:string, identity:array<string,string>, facts:array<int,array<string,mixed>>}
     */
    public static function extract(string $html): array
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $title = trim($xpath->evaluate('string(//title)'));
        $facts = [];
        $identity = [];
        $seen = [];

        $add = function (string $key, mixed $value, string $confidence, string $evidence, ?string $label = null) use (&$facts, &$seen) {
            if (! is_string($value)) {
                return;
            }
            $value = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5));
            $sig = $key.'|'.$label.'|'.FactNormalizer::value($key, $value);
            if ($value === '' || mb_strlen($value) > 500 || isset($seen[$sig])) {
                return;
            }
            $seen[$sig] = true;
            $facts[] = ['fact_key' => $key, 'item_label' => $label, 'value' => $value,
                'confidence' => $confidence, 'evidence' => $evidence];
        };

        $businesses = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            self::collectBusinesses(json_decode(trim($node->textContent), true), $businesses);
        }
        // Several business entries (e.g. a directory page) must never be blended together.
        if (count($businesses) === 1) {
            $b = $businesses[0];
            $address = $b['address'] ?? null;
            if (is_array($address)) {
                $identity['city'] = is_string($address['addressLocality'] ?? null) ? $address['addressLocality'] : '';
                $address = implode(', ', array_filter(array_map(
                    fn ($k) => is_string($address[$k] ?? null) ? $address[$k] : null,
                    ['streetAddress', 'addressLocality', 'addressRegion', 'postalCode']
                )));
            }
            $map = ['business_name' => $b['name'] ?? null, 'phone' => $b['telephone'] ?? null,
                'email' => is_string($b['email'] ?? null) ? preg_replace('/^mailto:/i', '', $b['email']) : null,
                'address' => $address];
            foreach ($map as $key => $value) {
                $add($key, $value, 'high', 'Structured business data published on the page');
            }
            $hours = $b['openingHours'] ?? null;
            if (is_array($hours)) {
                $hours = implode('; ', array_filter($hours, 'is_string'));
            }
            $add('hours', $hours, 'medium', 'Structured business data published on the page');
            $identity += ['name' => (string) ($b['name'] ?? ''), 'phone' => is_string($b['telephone'] ?? null) ? $b['telephone'] : '',
                'address' => is_string($address) ? $address : ''];
        }

        foreach ($xpath->query('//a[@href]') as $a) {
            $href = trim($a->getAttribute('href'));
            if (preg_match('/^tel:([+\d\s().-]{7,25})$/i', rawurldecode($href), $m)) {
                $add('phone', $m[1], 'medium', 'Telephone link on the page');
            } elseif (preg_match('/^mailto:([^?]+)/i', $href, $m) && filter_var(rawurldecode($m[1]), FILTER_VALIDATE_EMAIL)) {
                $add('email', rawurldecode($m[1]), 'medium', 'Email link on the page');
            }
        }

        if (empty($identity['name'])) {
            $identity['name'] = trim($xpath->evaluate('string(//meta[@property="og:site_name"]/@content)'));
        }

        // Drop code and content that visitors cannot see (a common prompt-injection hiding place).
        $hidden = '//script|//style|//noscript|//template|//svg|//iframe|//*[@hidden]|//*[@aria-hidden="true"]'
            .'|//*[contains(translate(@style," ",""),"display:none")]|//*[contains(translate(@style," ",""),"visibility:hidden")]';
        foreach (iterator_to_array($xpath->query($hidden)) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $description = trim($xpath->evaluate('string(//meta[@name="description"]/@content)'));
        foreach (iterator_to_array($xpath->query('//br|//p|//div|//li|//tr|//h1|//h2|//h3|//h4|//td|//section')) as $node) {
            $node->appendChild($dom->createTextNode("\n"));
        }
        $body = $xpath->query('//body')->item(0)?->textContent ?? '';
        $text = trim($description."\n".$body);
        $text = preg_replace(['/[^\S\n]+/u', '/\s*\n\s*/u'], [' ', "\n"], $text) ?? '';

        return ['title' => mb_substr($title, 0, 200), 'text' => mb_substr($text, 0, 20000),
            'identity' => array_filter($identity), 'facts' => $facts];
    }

    private static function collectBusinesses(mixed $node, array &$found, int $depth = 0): void
    {
        if (! is_array($node) || $depth > 4) {
            return;
        }
        $type = implode(' ', array_filter((array) ($node['@type'] ?? []), 'is_string'));
        if ($type !== '' && preg_match(self::BUSINESS_TYPES, $type) && is_string($node['name'] ?? null)
            && (isset($node['telephone']) || isset($node['address']))) {
            $found[] = $node;

            return;
        }
        foreach ($node as $child) {
            self::collectBusinesses($child, $found, $depth + 1);
        }
    }
}
