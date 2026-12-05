<?php

namespace Mixality\Reporter\Context;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Remembers the last few exceptions of a logged-in user for 15 minutes.
 * Only class, file, line and time are stored: never messages, traces or variable values.
 */
final class ErrorLog
{
    public const MAX_ITEMS = 5;

    public const TTL_MINUTES = 15;

    public static function record(Throwable $e): void
    {
        // Called from the exception handler: it must never throw.
        try {
            $id = auth()->id();
            if ($id === null) {
                return;
            }

            $items = self::read($id);
            $items[] = [
                'class' => $e::class,
                'file' => self::relative($e->getFile()),
                'line' => $e->getLine(),
                'at' => now()->toIso8601String(),
            ];

            Cache::put(self::key($id), array_slice($items, -self::MAX_ITEMS), now()->addMinutes(self::TTL_MINUTES));
        } catch (Throwable) {
            // ignored on purpose
        }
    }

    /**
     * @return list<array{class: string, file: string, line: int, at: string}>
     */
    public static function recent(?Authenticatable $user): array
    {
        if ($user === null) {
            return [];
        }

        try {
            return self::read($user->getAuthIdentifier());
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{class: string, file: string, line: int, at: string}>
     */
    private static function read(mixed $id): array
    {
        if (! is_scalar($id) || $id === '') {
            return [];
        }

        $stored = Cache::get(self::key($id));
        if (! is_array($stored)) {
            return [];
        }

        // Writing renews the TTL, so older items are filtered out when reading.
        $limit = now()->subMinutes(self::TTL_MINUTES)->getTimestamp();
        $items = [];
        foreach ($stored as $item) {
            if (is_array($item) && isset($item['class'], $item['file'], $item['line'], $item['at'])
                && strtotime((string) $item['at']) >= $limit) {
                $items[] = [
                    'class' => (string) $item['class'],
                    'file' => (string) $item['file'],
                    'line' => (int) $item['line'],
                    'at' => (string) $item['at'],
                ];
            }
        }

        return array_slice($items, -self::MAX_ITEMS);
    }

    private static function relative(string $file): string
    {
        $base = rtrim(str_replace('\\', '/', base_path()), '/').'/';
        $file = str_replace('\\', '/', $file);

        // A file outside the project would reveal the server path: keep only its name.
        return str_starts_with($file, $base) ? substr($file, strlen($base)) : basename($file);
    }

    private static function key(int|string $id): string
    {
        return 'mixality-reporter:errors:'.$id;
    }
}
