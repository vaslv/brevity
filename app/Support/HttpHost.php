<?php

namespace App\Support;

use App\Services\Links\Domains\DomainName;
use InvalidArgumentException;

final class HttpHost
{
    public static function normalize(string $host): string
    {
        return self::tryNormalize($host)
            ?? throw new InvalidArgumentException('Invalid HTTP host.');
    }

    public static function tryNormalize(string $host): ?string
    {
        $host = trim($host, " \t\r\n");

        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $address = substr($host, 1, -1);

            $packed = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? false : inet_pton($address);

            return $packed === false ? null : '['.inet_ntop($packed).']';
        }

        return DomainName::tryToAscii($host);
    }
}
