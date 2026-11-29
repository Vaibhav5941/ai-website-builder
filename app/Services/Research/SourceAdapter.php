<?php

namespace App\Services\Research;

/** Implement this and register it in AppServiceProvider to add or replace a research provider. */
interface SourceAdapter
{
    public function supports(string $sourceType): bool;

    public function research(string $url): ResearchResult;
}
