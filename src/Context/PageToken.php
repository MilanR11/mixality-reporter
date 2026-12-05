<?php

namespace Mixality\Reporter\Context;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Encrypted description of the page the report comes from (route, action, HTTP method).
 * The form carries it as an opaque string, so the visitor can neither read nor forge it.
 */
final class PageToken
{
    private const MARK = 'mxr-page';

    private const MAX_LENGTH = 200;

    public static function make(Request $page, ?Authenticatable $user): ?string
    {
        try {
            $route = $page->route();
            $name = $route?->getName();
            if ($route === null || $user === null || ! is_string($name) || $name === '' || str_starts_with($name, 'mixality-reporter.')) {
                return null;
            }

            $action = ltrim($route->getActionName(), '\\');
            if ($action === 'Closure' || str_contains($action, 'Closure')) {
                $action = null;
            }

            return Crypt::encryptString(json_encode([
                'p' => self::MARK,
                'u' => (string) $user->getAuthIdentifier(),
                'route' => $name,
                'action' => $action,
                'method' => $page->method(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{route?: string, action?: string, method?: string}
     */
    public static function read(mixed $token, ?Authenticatable $user): array
    {
        if (! is_string($token) || $token === '' || $user === null) {
            return [];
        }

        try {
            $data = json_decode(Crypt::decryptString($token), true);
            if (! is_array($data) || ($data['p'] ?? null) !== self::MARK || ($data['u'] ?? null) !== (string) $user->getAuthIdentifier()) {
                return [];
            }

            $out = [];
            foreach (['route', 'action', 'method'] as $key) {
                $value = $data[$key] ?? null;
                if (is_string($value) && $value !== '' && mb_strlen($value) <= self::MAX_LENGTH && ! preg_match('/[\x00-\x1F\x7F]/', $value)) {
                    $out[$key] = $value;
                }
            }

            return $out;
        } catch (Throwable) {
            return [];
        }
    }
}
