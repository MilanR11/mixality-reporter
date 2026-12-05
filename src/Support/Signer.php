<?php

namespace Mixality\Reporter\Support;

/**
 * HMAC-SHA256 signature of a request as defined in docs/api-site.md.
 */
final class Signer
{
    public function __construct(private readonly string $secret)
    {
    }

    /**
     * Canonical string: five lines joined with LF, without a trailing LF.
     */
    public static function canonical(string $method, string $pathWithQuery, string $timestamp, string $nonce, string $body): string
    {
        return implode("\n", [
            strtoupper($method),
            $pathWithQuery,
            $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);
    }

    public function sign(string $method, string $pathWithQuery, string $timestamp, string $nonce, string $body): string
    {
        return hash_hmac('sha256', self::canonical($method, $pathWithQuery, $timestamp, $nonce, $body), $this->secret);
    }

    public function __debugInfo(): array
    {
        return [];
    }
}
