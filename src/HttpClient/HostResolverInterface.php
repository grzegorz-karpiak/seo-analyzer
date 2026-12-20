<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

interface HostResolverInterface
{
    /**
     * Resolves a host name to its IP addresses.
     *
     * @param string $host Host name without scheme or port.
     * @return list<string> IPv4 and/or IPv6 addresses; an empty list when the host cannot be resolved.
     */
    public function resolve(string $host): array;
}
