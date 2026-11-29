<?php

namespace App\Core;

/**
 * Rejects AI-written copy containing specifics that the approved facts do not support.
 * This is a heuristic English-language safety net, not proof of truthfulness:
 * the owner must still review the copy.
 */
final class GroundingGuard
{
    private const CLAIMS = [
        'award' => '/\baward/iu',
        'certification' => '/\b(certified|certification|accredited|iso\b)/iu',
        'licence' => '/\b(licen[cs]ed|insured|government[- ]approved)\b/iu',
        'history' => '/\b(since|established|founded|decades?|generations?|years? (of|in)\b|for years|over the years|long[- ]standing)/iu',
        'number in words' => '/\b(one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|fifteen|twenty|thirty|forty|fifty|hundred|thousand|million)s?\b.{0,20}\b(years?|customers?|clients?|projects?|branches|outlets)\b|\b(dozens|hundreds|thousands|millions) of\b/iu',
        'superlative' => '/\b(best|finest|leading|premier|top[- ]rated|number one|no\.? ?1|unmatched|unrivall?ed|most (trusted|popular|loved))\b|#1/iu',
        'reputation' => '/\b(trusted by|loved by|customers? (love|rave|trust)|five[- ]star|highly rated|rated|reviews?|renowned|famous|popular)\b/iu',
        'guarantee' => '/\b(guarantee[ds]?|warranty|money[- ]back|risk[- ]free)\b/iu',
        'offer' => '/\b(free|discounts?|offers?|lowest price|affordable|cheap)\b/iu',
        'availability' => '/\b(24\s*[\/x]\s*7|round the clock|open (daily|every day|all week)|same[- ]day|home delivery|we deliver|doorstep|walk[- ]ins?)\b/iu',
        'ownership' => '/\b(family[- ](owned|run)|locally[- ]owned|women[- ]owned)\b/iu',
        'qualification' => '/\b(experienced|expert|specialists?|qualified|trained|skilled|master)\b/iu',
        'product claim' => '/\b(organic|home[- ]?made|fresh(ly)?|authentic|natural|eco[- ]friendly|vegan|vegetarian|halal|imported|hand[- ]?made|hygienic)\b/iu',
    ];

    /** @return array<int,string> reasons; empty means the text passed */
    public static function violations(string $text, string $corpus): array
    {
        $problems = [];
        $corpusLower = mb_strtolower($corpus);

        if (preg_match_all('/\p{Nd}+(?:[.,:]\p{Nd}+)*/u', $text, $m)) {
            preg_match_all('/\p{Nd}+(?:[.,:]\p{Nd}+)*/u', $corpus, $known);
            foreach ($m[0] as $number) {
                if (! in_array($number, $known[0], true)) {
                    $problems[] = "unsupported number \"$number\"";
                }
            }
        }
        if (preg_match_all('/[^\s@<>()]+@[^\s@<>()]+\.[a-z]{2,}|https?:\/\/\S+|www\.\S+|\b[a-z0-9-]+\.(com|in|org|net|co)\b/iu', $text, $m)) {
            foreach ($m[0] as $contact) {
                if (! str_contains($corpusLower, mb_strtolower(rtrim($contact, '.,')))) {
                    $problems[] = "unsupported email or link \"$contact\"";
                }
            }
        }
        foreach (self::CLAIMS as $name => $pattern) {
            if (preg_match_all($pattern, $text, $m)) {
                foreach ($m[0] as $phrase) {
                    if (! preg_match('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower($phrase), '/').'/u', $corpusLower)) {
                        $problems[] = "unsupported $name claim \"$phrase\"";
                    }
                }
            }
        }
        if (preg_match('/<[a-z!\/][^>]*>/i', $text)) {
            $problems[] = 'contains HTML';
        }

        return array_values(array_unique($problems));
    }
}
