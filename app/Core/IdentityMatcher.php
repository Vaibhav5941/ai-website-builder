<?php

namespace App\Core;

/**
 * Decides whether a source describes the owner's business. It errs towards asking:
 * only MATCH lets a source's facts be used without an explicit confirmation.
 *
 * Identity arrays use the keys: name, city, address, phone, domain.
 */
final class IdentityMatcher
{
    public const MATCH = 'match';

    public const UNCERTAIN = 'uncertain';

    /**
     * @return array{verdict:string, matched:array<int,string>, differing:array<int,string>}
     */
    public static function compare(array $mine, array $theirs): array
    {
        $matched = [];
        $differing = [];

        $a = FactNormalizer::phone((string) ($mine['phone'] ?? ''));
        $b = FactNormalizer::phone((string) ($theirs['phone'] ?? ''));
        if (strlen($a) >= 7 && strlen($b) >= 7) {
            $a === $b ? $matched[] = 'phone' : $differing[] = 'phone';
        }

        if (! empty($mine['domain']) && ! empty($theirs['domain'])) {
            FactNormalizer::host($mine['domain']) === FactNormalizer::host($theirs['domain'])
                ? $matched[] = 'domain' : $differing[] = 'domain';
        }

        if (! empty($theirs['name'])) {
            self::namesSimilar((string) ($mine['name'] ?? ''), $theirs['name'])
                ? $matched[] = 'name' : $differing[] = 'name';
        }

        $city = FactNormalizer::text((string) ($mine['city'] ?? ''));
        $theirPlace = FactNormalizer::text(($theirs['city'] ?? '').' '.($theirs['address'] ?? ''));
        if ($city !== '' && $theirPlace !== '') {
            str_contains(' '.$theirPlace.' ', ' '.$city.' ') ? $matched[] = 'city' : $differing[] = 'city';
        }

        if (! empty($mine['address']) && ! empty($theirs['address'])) {
            self::overlap($mine['address'], $theirs['address']) >= 0.6
                ? $matched[] = 'address' : $differing[] = 'address';
        }

        $strongId = in_array('phone', $matched, true) || in_array('domain', $matched, true);
        $nameAndPlace = in_array('name', $matched, true)
            && (in_array('city', $matched, true) || in_array('address', $matched, true));

        $verdict = self::UNCERTAIN;
        if (! in_array('name', $differing, true) && ! in_array('city', $differing, true)) {
            // A name alone is never enough: many businesses share names.
            if (($strongId && count($matched) >= 2) || ($nameAndPlace && $differing === [])) {
                $verdict = self::MATCH;
            }
        }

        return ['verdict' => $verdict, 'matched' => $matched, 'differing' => $differing];
    }

    private static function namesSimilar(string $a, string $b): bool
    {
        $a = FactNormalizer::text($a);
        $b = FactNormalizer::text($b);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b || str_contains(" $b ", " $a ") || str_contains(" $a ", " $b ")) {
            return true;
        }

        return self::overlap($a, $b) >= 0.75;
    }

    private static function overlap(string $a, string $b): float
    {
        $x = array_unique(array_filter(explode(' ', FactNormalizer::text($a))));
        $y = array_unique(array_filter(explode(' ', FactNormalizer::text($b))));
        $smaller = min(count($x), count($y));

        return $smaller === 0 ? 0.0 : count(array_intersect($x, $y)) / $smaller;
    }
}
