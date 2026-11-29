<?php

namespace App\Services\Research;

use App\Core\FactNormalizer;

class PlatformDetector
{
    /** Classifies by host so a social or Maps link typed into the website box is still never scraped. */
    public static function typeFor(string $url, string $declared): string
    {
        $host = FactNormalizer::host($url);
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('/(^|\.)(facebook\.com|fb\.com|instagram\.com|x\.com|twitter\.com|linkedin\.com|tiktok\.com|youtube\.com|youtu\.be|wa\.me|whatsapp\.com|threads\.net|pinterest\.com)$/', $host)) {
            return 'social';
        }
        if (preg_match('/(^|\.)(g\.page|goo\.gl|share\.google|business\.google\.com)$/', $host)
            || preg_match('/^maps\.google\./', $host)
            || (preg_match('/(^|\.)google\.[a-z.]+$/', $host) && preg_match('#^/(maps|search)#', $path))) {
            return 'google_listing';
        }

        return $declared;
    }
}
