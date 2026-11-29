<?php

namespace App\Services\Research;

use App\Core\RobotsRules;
use App\Core\UnsafeUrlException;
use App\Core\UrlGuard;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The only place that requests user-supplied URLs. */
class SafeFetcher
{
    public function __construct(private UrlGuard $guard) {}

    /** @return array{html:string, url:string} */
    public function fetchPage(string $url): array
    {
        $max = config('sitebuilder.research.max_redirects');
        for ($hop = 0; $hop <= $max; $hop++) {
            $target = $this->inspect($url);
            $this->checkRobots($target);
            $response = $this->request($target);

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');
                if ($location === '') {
                    break;
                }
                $url = (string) UriResolver::resolve(Utils::uriFor($target['url']), Utils::uriFor($location));
                if (preg_match('#/(login|signin|sign-in|checkpoint|accounts)\b#i', (string) parse_url($url, PHP_URL_PATH))) {
                    throw new FetchFailed(true, 'The page requires a login, so it was not read.');
                }

                continue;
            }
            if (in_array($response->status(), [401, 402, 403, 429, 451, 999], true)) {
                throw new FetchFailed(true, "The website refused automated access (HTTP {$response->status()}).");
            }
            if (! $response->successful()) {
                throw new FetchFailed(false, "The page could not be loaded (HTTP {$response->status()}).");
            }
            if (! preg_match('#text/(html|plain)|application/xhtml#i', $response->header('Content-Type'))) {
                throw new FetchFailed(false, 'The link is not a readable web page.');
            }
            $body = $response->body();
            if (strlen($body) > config('sitebuilder.research.max_bytes')) {
                throw new FetchFailed(false, 'The page is too large to read.');
            }
            if (preg_match('/(g-recaptcha-response|cf-challenge|challenge-platform\/h\/|<title>\s*(just a moment|attention required|access denied))/i', $body)) {
                throw new FetchFailed(true, 'The website showed a bot check, so it was not read.');
            }

            return ['html' => $body, 'url' => $target['url']];
        }
        throw new FetchFailed(false, 'The link redirected too many times.');
    }

    private function inspect(string $url): array
    {
        try {
            return $this->guard->inspect($url);
        } catch (UnsafeUrlException $e) {
            throw new FetchFailed(false, $e->getMessage());
        }
    }

    private function checkRobots(array $target): void
    {
        $parts = parse_url($target['url']);
        $robotsUrl = $parts['scheme'].'://'.$target['host'].'/robots.txt';
        $response = $this->request($this->inspect($robotsUrl));
        $status = $response->status();

        if ($status >= 500) {
            throw new FetchFailed(true, 'The site\'s crawling rules could not be checked, so the page was not read.');
        }
        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            // Conservative: we do not guess the rules behind a redirected robots.txt.
            $location = $response->header('Location');
            $next = (string) UriResolver::resolve(Utils::uriFor($robotsUrl), Utils::uriFor($location));
            $response = $this->request($this->inspect($next));
            if ($response->redirect() || $response->serverError()) {
                throw new FetchFailed(true, 'The site\'s crawling rules could not be checked, so the page was not read.');
            }
        }
        if (! $response->successful()) {
            return; // No robots.txt (4xx) means no crawling restrictions are declared.
        }
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        if (! RobotsRules::allows(substr($response->body(), 0, 500000), $path, 'AIBuildsMyWebsiteBot')) {
            throw new FetchFailed(true, 'The site\'s robots.txt does not allow automated reading of this page.');
        }
    }

    private function request(array $target): Response
    {
        $limit = config('sitebuilder.research.max_bytes');
        try {
            return Http::withUserAgent(config('sitebuilder.research.user_agent'))
                ->connectTimeout(6)->timeout(config('sitebuilder.research.timeout'))
                ->withOptions([
                    'allow_redirects' => false,
                    // A proxy would resolve DNS itself and defeat IP pinning.
                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"]],
                    'progress' => function ($total, $received) use ($limit) {
                        if ($received > $limit) {
                            throw new FetchFailed(false, 'The page is too large to read.');
                        }
                    },
                ])->get($target['url']);
        } catch (FetchFailed $e) {
            throw $e;
        } catch (Throwable) {
            throw new FetchFailed(false, 'The website could not be reached.');
        }
    }
}
