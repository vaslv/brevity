<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Parses the `app.trusted_proxies` value (TRUSTED_PROXIES) into the list
 * Laravel's TrustProxies middleware expects (r37). Kept as a pure helper so
 * the parsing is unit-tested without booting the framework.
 */
final class TrustedProxies
{
    /**
     * A comma-separated list of addresses or CIDRs. Empty means that no proxy
     * is trusted; trusting every proxy ('*') is refused, because any client
     * could then forge the client IP.
     *
     * @return array<int, string>
     */
    public static function parse(?string $raw): array
    {
        $proxies = array_values(array_filter(
            array_map('trim', explode(',', (string) $raw)),
            static fn (string $proxy): bool => $proxy !== '',
        ));

        if (array_intersect($proxies, ['*', '**']) !== []) {
            throw new InvalidArgumentException(
                'TRUSTED_PROXIES must list the proxy subnet; trusting every proxy is not allowed.'
            );
        }

        return $proxies;
    }
}
