<?php

declare(strict_types=1);

namespace SeoAnalyzer\Resource;

use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchPolicy;

/**
 * Fetches the optional robots.txt and sitemap.xml of the analyzed origin.
 *
 * Disabled by default at the call site (D-007): a single-page analysis must not
 * silently become a crawler. Only the origin of the analyzed document is
 * requested, and transport failures degrade to a missing resource.
 */
final class ResourceFetcher
{
    /**
     * Content types served for robots.txt and sitemap.xml, so the hardened
     * FetchPolicy of the document fetch can be reused.
     */
    private const CONTENT_TYPES = ['text/plain', 'application/xml', 'text/xml', 'application/xhtml+xml', 'text/html'];

    public function __construct(private readonly FetcherInterface $fetcher)
    {
    }

    public function fetchFor(string $documentUrl): ResourceSet
    {
        $origin = self::originOf($documentUrl);
        if ($origin === null) {
            return new ResourceSet();
        }
        $policy = new FetchPolicy(allowedContentTypes: self::CONTENT_TYPES);

        return new ResourceSet(
            robots: $this->fetchOptional($origin . '/robots.txt', $policy),
            sitemap: $this->fetchOptional($origin . '/sitemap.xml', $policy),
        );
    }

    private function fetchOptional(string $url, FetchPolicy $policy): ?string
    {
        try {
            return $this->fetcher->fetch($url, ['fetch_policy' => $policy])->body;
        } catch (HttpException | InputException) {
            return null;
        }
    }

    private static function originOf(string $url): ?string
    {
        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['scheme'], $parsed['host'])) {
            return null;
        }
        $scheme = strtolower($parsed['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        return $scheme . '://' . $parsed['host'] . $port;
    }
}
