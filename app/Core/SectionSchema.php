<?php

namespace App\Core;

/**
 * The shape of every website section. Used to validate editor input and to sanitise AI output.
 */
final class SectionSchema
{
    /**
     * 'text' fields: name => max length. 'items' fields: item field => max length.
     * 'ai' lists the fields Gemini is allowed to write; everything else comes from approved facts.
     */
    public const SECTIONS = [
        'hero' => ['label' => 'Hero', 'text' => ['headline' => 120, 'subheadline' => 300, 'cta_label' => 40], 'items' => [], 'ai' => ['headline', 'subheadline', 'cta_label']],
        'about' => ['label' => 'About', 'text' => ['heading' => 120, 'body' => 2000], 'items' => [], 'ai' => ['heading', 'body']],
        'services' => ['label' => 'Services', 'text' => ['heading' => 120, 'intro' => 500], 'items' => ['name' => 150, 'description' => 500], 'ai' => ['heading', 'intro']],
        'pricing' => ['label' => 'Products and pricing', 'text' => ['heading' => 120, 'intro' => 500], 'items' => ['name' => 150, 'price' => 60, 'description' => 300], 'ai' => ['heading', 'intro']],
        'gallery' => ['label' => 'Gallery', 'text' => ['heading' => 120], 'items' => [], 'ai' => ['heading']],
        'why_us' => ['label' => 'Why choose us', 'text' => ['heading' => 120], 'items' => ['title' => 150, 'text' => 500], 'ai' => ['heading']],
        'testimonials' => ['label' => 'Testimonials', 'text' => ['heading' => 120], 'items' => ['quote' => 1000, 'author' => 150], 'ai' => []],
        'contact' => ['label' => 'Location and contact', 'text' => ['heading' => 120, 'intro' => 500, 'phone' => 40, 'email' => 150, 'address' => 300], 'items' => [], 'ai' => ['heading', 'intro']],
        'hours' => ['label' => 'Business hours', 'text' => ['heading' => 120, 'body' => 600], 'items' => [], 'ai' => []],
        'cta' => ['label' => 'Call to action', 'text' => ['heading' => 120, 'text' => 400, 'button_label' => 40], 'items' => [], 'ai' => ['heading', 'text', 'button_label']],
        'footer' => ['label' => 'Footer', 'text' => ['tagline' => 200], 'items' => [], 'ai' => ['tagline']],
    ];

    public static function has(string $type): bool
    {
        return isset(self::SECTIONS[$type]);
    }

    /**
     * Keeps only known fields, as trimmed length-limited plain strings.
     */
    public static function sanitize(string $type, array $content, int $maxItems = 100): array
    {
        $schema = self::SECTIONS[$type] ?? ['text' => [], 'items' => []];
        $clean = [];
        foreach ($schema['text'] as $field => $max) {
            $clean[$field] = self::str($content[$field] ?? '', $max);
        }
        if ($schema['items'] !== []) {
            $clean['items'] = [];
            $items = is_array($content['items'] ?? null) ? $content['items'] : [];
            foreach (array_slice(array_values($items), 0, $maxItems) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $row = [];
                foreach ($schema['items'] as $field => $max) {
                    $row[$field] = self::str($item[$field] ?? '', $max);
                }
                if (implode('', $row) !== '') {
                    $clean['items'][] = $row;
                }
            }
        }

        return $clean;
    }

    private static function str(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, $max) : '';
    }
}
