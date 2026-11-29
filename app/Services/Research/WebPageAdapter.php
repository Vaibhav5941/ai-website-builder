<?php

namespace App\Services\Research;

use App\Core\HtmlExtractor;

class WebPageAdapter implements SourceAdapter
{
    public function __construct(protected SafeFetcher $fetcher) {}

    public function supports(string $sourceType): bool
    {
        return $sourceType === 'website';
    }

    public function research(string $url): ResearchResult
    {
        try {
            $page = $this->fetcher->fetchPage($url);
        } catch (FetchFailed $e) {
            return new ResearchResult($e->blocked ? 'blocked' : 'failed',
                $e->getMessage().' Paste the details below or add them as facts yourself.');
        }
        $data = HtmlExtractor::extract($page['html']);
        if (mb_strlen($data['text']) < 150 && $data['facts'] === []) {
            return new ResearchResult('blocked',
                'No readable content was found (the page may need JavaScript or a login). Paste the details below instead.');
        }
        $data['identity']['domain'] = (string) parse_url($page['url'], PHP_URL_HOST);

        return new ResearchResult('read', 'Read the publicly visible text on this page only.',
            trim($data['title']."\n".$data['text']), $data['identity'], $data['facts']);
    }
}
