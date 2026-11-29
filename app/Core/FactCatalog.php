<?php

namespace App\Core;

/**
 * The only fact types the application accepts, from any source (including AI).
 */
final class FactCatalog
{
    /** key => [label, multi: several different values may all be true] */
    public const TYPES = [
        'business_name' => ['Business name', false],
        'category' => ['Category', false],
        'description' => ['Description', false],
        'history' => ['Business history', false],
        'phone' => ['Phone number', false],
        'email' => ['Email address', false],
        'address' => ['Address', false],
        'website' => ['Website', false],
        'hours' => ['Business hours', false],
        'service' => ['Service', true],
        'product' => ['Product', true],
        'price' => ['Price', false],
        'highlight' => ['Highlight or claim', true],
        'testimonial' => ['Testimonial', true],
        'social' => ['Social link', true],
    ];

    public static function has(string $key): bool
    {
        return isset(self::TYPES[$key]);
    }

    public static function label(string $key): string
    {
        return self::TYPES[$key][0] ?? $key;
    }

    public static function isMulti(string $key): bool
    {
        return self::TYPES[$key][1] ?? false;
    }

    /** A price only makes sense with the name of the thing being priced. */
    public static function requiresItemLabel(string $key): bool
    {
        return $key === 'price';
    }
}
