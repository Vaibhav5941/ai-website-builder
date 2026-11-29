<?php

namespace App\Core;

final class ConflictFinder
{
    /** Free-text fields differ in wording naturally, so they are reviewed rather than conflicted. */
    private const NEVER_CONFLICT = ['description', 'category', 'business_name', 'history'];

    /**
     * @param  array<int, array{id:int|string, fact_key:string, group_key:string, value:string}>  $facts
     *                                                                                               Pass only usable facts (not rejected, not from unconfirmed sources).
     * @return array<string, array<int, int|string>> group key => ids of the competing facts
     */
    public static function find(array $facts): array
    {
        $groups = [];
        foreach ($facts as $fact) {
            if (FactCatalog::isMulti($fact['fact_key']) || in_array($fact['fact_key'], self::NEVER_CONFLICT, true)) {
                continue;
            }
            $normalized = FactNormalizer::value($fact['fact_key'], $fact['value']);
            $groups[$fact['group_key']][$normalized][] = $fact['id'];
        }

        $conflicts = [];
        foreach ($groups as $groupKey => $variants) {
            if (count($variants) > 1) {
                $conflicts[$groupKey] = array_merge(...array_values($variants));
            }
        }

        return $conflicts;
    }
}
