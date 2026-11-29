<?php

namespace App\Core;

final class FactNormalizer
{
    public static function text(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $value) ?? '';

        return trim($value);
    }

    public static function phone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        // Compare the subscriber number so +91 98765 43210 equals 098765-43210.
        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    public static function host(string $url): string
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return preg_replace('/^www\./', '', $host) ?? $host;
    }

    public static function value(string $key, string $value): string
    {
        return match ($key) {
            'phone' => self::phone($value),
            'email' => strtolower(trim($value)),
            'website', 'social' => rtrim(preg_replace('#^https?://(www\.)?#i', '', strtolower(trim($value))) ?? '', '/'),
            'price' => self::price($value),
            default => self::text($value),
        };
    }

    public static function price(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $v = preg_replace('/(₹|\brs\.?|\binr\b|\/-)/u', '', $v) ?? $v;
        $v = preg_replace('/(?<=\d),(?=\d)/', '', $v) ?? $v;
        $v = preg_replace('/(\d)\.0{1,2}(?!\d)/', '$1', $v) ?? $v;

        return trim(preg_replace('/\s+/u', ' ', $v) ?? $v);
    }

    /**
     * Facts sharing a group key are competing answers to one question.
     * Multi-value facts get one group per distinct value, so they never conflict.
     */
    public static function groupKey(string $key, ?string $itemLabel, string $value): string
    {
        $suffix = match (true) {
            FactCatalog::requiresItemLabel($key) => self::text((string) $itemLabel),
            FactCatalog::isMulti($key) => self::value($key, $value),
            default => '',
        };

        return $suffix === '' ? $key : $key.':'.substr(hash('sha256', $suffix), 0, 24);
    }
}
