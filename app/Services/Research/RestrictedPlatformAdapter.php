<?php

namespace App\Services\Research;

/**
 * Social networks and Google Business listings require logins or prohibit automated
 * collection in their terms, so no request is made. The owner pastes the details.
 * Replace this class with an official-API adapter to automate them.
 */
class RestrictedPlatformAdapter implements SourceAdapter
{
    public function supports(string $sourceType): bool
    {
        return in_array($sourceType, ['social', 'google_listing'], true);
    }

    public function research(string $url): ResearchResult
    {
        return new ResearchResult('manual',
            'Not read automatically: this platform restricts automated access. Open the link yourself, then paste the details below.');
    }
}
