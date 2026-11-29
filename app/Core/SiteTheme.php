<?php

namespace App\Core;

final class SiteTheme
{
    public const CATEGORIES = [
        'restaurant' => 'Restaurant or café',
        'salon' => 'Salon or beauty',
        'retail' => 'Retail shop',
        'professional' => 'Professional services',
        'local_service' => 'Local service business',
        'other' => 'Other',
    ];

    public const STYLES = ['modern' => 'Modern', 'minimal' => 'Minimal', 'elegant' => 'Elegant', 'bold' => 'Bold', 'classic' => 'Classic'];

    /** name => [accent, accent-dark, page background, soft background, text]. Contrast is unit-tested. */
    public const PALETTES = [
        'ember' => ['#a83d12', '#4a1d0b', '#fffaf5', '#fbeee3', '#2b1a12'],
        'rose' => ['#9d2f58', '#3d1526', '#fffafb', '#f9ecf0', '#2c1a21'],
        'ocean' => ['#0b5c8c', '#0a2a40', '#f9fcfe', '#e8f2f8', '#10222e'],
        'forest' => ['#216344', '#10291d', '#fafcf9', '#eaf2ea', '#15241b'],
        'slate' => ['#374151', '#111827', '#ffffff', '#f1f3f6', '#111827'],
        'plum' => ['#6b3fa0', '#2a1745', '#fcfaff', '#f1ebf9', '#20152e'],
    ];

    /** @return array{style:string, palette:string} */
    public static function defaultsFor(string $category): array
    {
        return match ($category) {
            'restaurant' => ['style' => 'classic', 'palette' => 'ember'],
            'salon' => ['style' => 'elegant', 'palette' => 'rose'],
            'retail' => ['style' => 'bold', 'palette' => 'plum'],
            'professional' => ['style' => 'minimal', 'palette' => 'slate'],
            'local_service' => ['style' => 'modern', 'palette' => 'ocean'],
            default => ['style' => 'modern', 'palette' => 'forest'],
        };
    }

    public static function servicesHeading(string $category): string
    {
        return $category === 'restaurant' ? 'From our kitchen' : 'Our services';
    }

    public static function pricingHeading(string $category): string
    {
        return match ($category) {
            'restaurant' => 'Menu',
            'retail' => 'Products and prices',
            default => 'Pricing',
        };
    }
}
