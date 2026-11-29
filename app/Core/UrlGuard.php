<?php

namespace App\Core;

use Closure;

/**
 * SSRF protection. Every URL (including each redirect hop) must pass inspect(),
 * and the request must be pinned to the returned IP to defeat DNS rebinding.
 */
final class UrlGuard
{
    /** @param null|Closure(string):array<int,string> $resolver */
    public function __construct(private ?Closure $resolver = null) {}

    /**
     * @return array{url:string, host:string, port:int, ip:string}
     *
     * @throws UnsafeUrlException
     */
    public function inspect(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host']) || empty($parts['scheme']) || preg_match('/[\s\x00-\x1f\\\\]/', $url)) {
            throw new UnsafeUrlException('This is not a valid web address.');
        }
        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new UnsafeUrlException('Only http and https links are allowed.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrlException('Links containing a username or password are not allowed.');
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443], true)) {
            throw new UnsafeUrlException('Only the standard web ports are allowed.');
        }

        $host = rtrim(strtolower($parts['host']), '.');
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            throw new UnsafeUrlException('Links to raw IP addresses are not allowed.');
        }
        if (! str_contains($host, '.') || preg_match('/\.(local|localhost|internal|lan|home|test|invalid)$/', $host)
            || preg_match('/^[0-9.]+$|^0x/', $host)) {
            throw new UnsafeUrlException('Links to local or private hosts are not allowed.');
        }

        $ips = $this->resolver ? ($this->resolver)($host) : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            throw new UnsafeUrlException('The website address could not be found.');
        }
        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                throw new UnsafeUrlException('This link points to a private or reserved network address.');
            }
        }

        return ['url' => $url, 'host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    public static function isPublicIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        if (str_contains($ip, ':')) {
            // Only global unicast 2000::/3, excluding 6to4 which can embed private IPv4.
            return (bool) preg_match('/^[23]/', $ip) && ! str_starts_with(strtolower($ip), '2002:');
        }
        // Ranges PHP's flags do not cover: carrier-grade NAT, benchmarking, multicast, protocol blocks.
        foreach ([['100.64.0.0', 10], ['198.18.0.0', 15], ['224.0.0.0', 4], ['192.0.0.0', 24]] as [$net, $bits]) {
            $mask = -1 << (32 - $bits);
            if ((ip2long($ip) & $mask) === (ip2long($net) & $mask)) {
                return false;
            }
        }

        return true;
    }
}
