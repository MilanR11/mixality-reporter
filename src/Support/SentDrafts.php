<?php

namespace Mixality\Reporter\Support;

use Illuminate\Support\Facades\Cache;
use Throwable;

/** Reports prepared by Mixo in the chat which the person has already sent (ids of the messages), in the cache of the site. */
final class SentDrafts
{
    private const TTL = 90 * 24 * 3600;

    public static function add(string $email, mixed $id): void
    {
        if (! is_string($id) || ! preg_match('/^m\d{1,18}$/', $id)) {
            return;
        }
        try {
            Cache::put(self::key($email), array_slice([...self::all($email), $id], -50), self::TTL);
        } catch (Throwable) {
            // The cache must never break sending of a report.
        }
    }

    /** @return list<string> */
    public static function all(string $email): array
    {
        $ids = Cache::get(self::key($email));

        return is_array($ids) ? array_values($ids) : [];
    }

    private static function key(string $email): string
    {
        return 'mixality-reporter:drafts:'.sha1(strtolower($email));
    }
}
