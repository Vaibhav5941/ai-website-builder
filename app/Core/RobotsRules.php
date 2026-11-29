<?php

namespace App\Core;

final class RobotsRules
{
    /**
     * RFC 9309 matching: the most specific user-agent group applies, then the
     * longest matching rule wins, with Allow winning ties.
     */
    public static function allows(string $robotsTxt, string $path, string $agent): bool
    {
        $groups = [];
        $agents = [];
        $lastWasAgent = false;
        foreach (preg_split('/\R/', $robotsTxt) ?: [] as $line) {
            $line = trim(preg_replace('/#.*/', '', $line) ?? '');
            if (! str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);
            if ($field === 'user-agent') {
                if (! $lastWasAgent) {
                    $agents = [];
                }
                $agents[] = strtolower($value);
                $groups[strtolower($value)] ??= [];
                $lastWasAgent = true;

                continue;
            }
            $lastWasAgent = false;
            if (($field === 'allow' || $field === 'disallow') && $value !== '') {
                foreach ($agents as $a) {
                    $groups[$a][] = [$field === 'allow', $value];
                }
            }
        }

        $rules = $groups[strtolower($agent)] ?? $groups['*'] ?? [];
        $allowed = true;
        $best = -1;
        foreach ($rules as [$allow, $pattern]) {
            $anchored = str_ends_with($pattern, '$');
            $regex = str_replace('\*', '.*', preg_quote($anchored ? substr($pattern, 0, -1) : $pattern, '#'));
            if (preg_match('#^'.$regex.($anchored ? '$' : '').'#', $path)) {
                $length = strlen($pattern);
                if ($length > $best || ($length === $best && $allow)) {
                    $best = $length;
                    $allowed = $allow;
                }
            }
        }

        return $allowed;
    }
}
