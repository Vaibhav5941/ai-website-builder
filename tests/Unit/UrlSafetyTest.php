<?php

namespace Tests\Unit;

use App\Core\RobotsRules;
use App\Core\UnsafeUrlException;
use App\Core\UrlGuard;
use PHPUnit\Framework\TestCase;

class UrlSafetyTest extends TestCase
{
    private function blocked(string $url, array $ips = ['93.184.216.34']): bool
    {
        try {
            (new UrlGuard(fn () => $ips))->inspect($url);

            return false;
        } catch (UnsafeUrlException) {
            return true;
        }
    }

    public function test_dangerous_urls_are_blocked(): void
    {
        foreach (['file:///etc/passwd', 'ftp://example.com', 'http://127.0.0.1', 'http://[::1]/', 'http://localhost/',
            'http://2130706433/', 'http://user:pw@example.com/', 'http://example.com:3306/', 'http://db.internal/', 'not a url'] as $url) {
            $this->assertTrue($this->blocked($url), $url);
        }
    }

    public function test_hostnames_resolving_to_private_addresses_are_blocked(): void
    {
        foreach (['10.0.0.5', '127.0.0.1', '169.254.169.254', '192.168.1.1', '100.64.0.1', '::1', 'fd00::1', '::ffff:127.0.0.1', '2002:7f00:1::'] as $ip) {
            $this->assertTrue($this->blocked('https://rebind.example.com/', [$ip]), $ip);
        }
        $this->assertTrue($this->blocked('https://mixed.example.com/', ['93.184.216.34', '10.0.0.1']));
    }

    public function test_public_url_is_allowed_and_pinned(): void
    {
        $target = (new UrlGuard(fn () => ['93.184.216.34']))->inspect('https://example.com/page');

        $this->assertSame('93.184.216.34', $target['ip']);
        $this->assertSame(443, $target['port']);
    }

    public function test_robots_rules(): void
    {
        $robots = "User-agent: *\nDisallow: /private\nAllow: /private/menu\nDisallow: /*.pdf$\n\nUser-agent: BlockedBot\nDisallow: /";

        $this->assertTrue(RobotsRules::allows($robots, '/about', 'OurBot'));
        $this->assertFalse(RobotsRules::allows($robots, '/private/x', 'OurBot'));
        $this->assertTrue(RobotsRules::allows($robots, '/private/menu', 'OurBot'));
        $this->assertFalse(RobotsRules::allows($robots, '/a/list.pdf', 'OurBot'));
        $this->assertFalse(RobotsRules::allows($robots, '/about', 'BlockedBot'));
    }
}
