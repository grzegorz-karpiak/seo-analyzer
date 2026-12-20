<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

final class SystemHostResolver implements HostResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(string $host): array
    {
        $host = trim($host, '[]');
        $address = filter_var($host, FILTER_VALIDATE_IP);
        if ($address !== false) {
            return [$address];
        }

        $addresses = gethostbynamel($host);
        if ($addresses === false) {
            $addresses = [];
        }
        $records = @dns_get_record($host, DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                $ipv6 = $record['ipv6'] ?? null;
                if (is_string($ipv6)) {
                    $addresses[] = $ipv6;
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
