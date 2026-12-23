<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use InvalidArgumentException;

final class FetchPolicy
{
    public const DEFAULT_MAX_REDIRECTS = 5;
    public const DEFAULT_CONNECT_TIMEOUT = 5.0;
    public const DEFAULT_TOTAL_TIMEOUT = 10.0;
    public const DEFAULT_MAX_BODY_BYTES = 2097152;

    /**
     * @var list<string>
     */
    public readonly array $allowedContentTypes;

    /**
     * @var list<string>
     */
    public readonly array $allowedPrivateHosts;

    /**
     * @param list<string> $allowedContentTypes
     * @param list<string> $allowedPrivateHosts Hosts exempt from the destination address policy.
     *                                           Test-only: never set this in production.
     */
    public function __construct(
        public readonly int $maxRedirects = self::DEFAULT_MAX_REDIRECTS,
        public readonly float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        public readonly float $totalTimeout = self::DEFAULT_TOTAL_TIMEOUT,
        public readonly int $maxBodyBytes = self::DEFAULT_MAX_BODY_BYTES,
        array $allowedContentTypes = ['text/html', 'application/xhtml+xml'],
        array $allowedPrivateHosts = [],
    ) {
        if ($maxRedirects < 0) {
            throw new InvalidArgumentException('The maximum number of redirects must not be negative.');
        }
        if ($connectTimeout <= 0 || $totalTimeout <= 0) {
            throw new InvalidArgumentException('Timeouts must be greater than zero.');
        }
        if ($maxBodyBytes <= 0) {
            throw new InvalidArgumentException('The maximum body size must be greater than zero.');
        }
        if ($allowedContentTypes === []) {
            throw new InvalidArgumentException('At least one content type must be allowed.');
        }
        foreach ($allowedContentTypes as $contentType) {
            if (trim($contentType) === '') {
                throw new InvalidArgumentException('Allowed content types must not be empty strings.');
            }
        }
        foreach ($allowedPrivateHosts as $allowedHost) {
            if ($allowedHost === '') {
                throw new InvalidArgumentException('Allowed private hosts must not be empty strings.');
            }
        }
        // Media types are case-insensitive; keep them normalized for comparison.
        $this->allowedContentTypes = array_values(array_map(
            static fn (string $contentType): string => strtolower(trim($contentType)),
            $allowedContentTypes
        ));
        $this->allowedPrivateHosts = array_map(
            self::normalizeHost(...),
            array_values($allowedPrivateHosts)
        );
    }

    /**
     * Whether the host is exempt from the destination address policy.
     *
     * @param string $host
     * @return bool
     */
    public function allowsPrivateHost(string $host): bool
    {
        return in_array(self::normalizeHost($host), $this->allowedPrivateHosts, true);
    }

    private static function normalizeHost(string $host): string
    {
        return rtrim(strtolower(trim($host, '[]')), '.');
    }
}
