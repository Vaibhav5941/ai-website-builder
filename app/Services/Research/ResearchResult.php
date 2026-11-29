<?php

namespace App\Services\Research;

final class ResearchResult
{
    /** @param 'read'|'blocked'|'failed'|'manual' $status */
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly string $text = '',
        public readonly array $identity = [],
        public readonly array $facts = [],
    ) {}
}
