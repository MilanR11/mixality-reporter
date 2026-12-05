<?php

namespace Mixality\Reporter\Context;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Mixality\Reporter\Support\Limits;
use Throwable;

/**
 * Builds the "context" field of a report (docs/api-site.md). Never throws: on any problem the
 * affected key (or the whole context) is simply left out, a report is never blocked by it.
 *
 * Privacy: only the keys listed here are ever sent. No form contents, cookies, session, storage,
 * request headers, .env values or exception messages.
 */
class ContextBuilder
{
    private const MAX_CLIENT_BYTES = 32 * 1024;

    private const DEVICES = ['mobile', 'tablet', 'desktop'];

    /**
     * @return array<string, mixed>
     */
    public function build(Request $submit, ?Authenticatable $user): array
    {
        try {
            $context = PageToken::read($submit->input('page_ctx'), $user);

            foreach ([
                'app_version' => $this->appVersion(),
                'laravel_version' => $this->laravelVersion(),
                'php_version' => PHP_VERSION,
                'package_version' => $this->packageVersion(),
                'user_role' => $this->userRole($user),
            ] as $key => $value) {
                if ($value !== null && $value !== '') {
                    $context[$key] = $value;
                }
            }

            $errors = ErrorLog::recent($user);
            if ($errors !== []) {
                $context['server_errors'] = $errors;
            }

            // Browser keys go last and can never overwrite a server key.
            $context += $this->clientContext($submit->input('client_ctx'));

            return $this->trim($context);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Shortens the context until its JSON is below the limit: js_errors first, then server_errors,
     * then the browser string, finally the browser keys altogether.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function trim(array $context, int $maxBytes = Limits::MAX_CONTEXT_BYTES): array
    {
        foreach (['js_errors', 'server_errors'] as $key) {
            while ($this->jsonSize($context) > $maxBytes && ! empty($context[$key])) {
                array_pop($context[$key]);
                if ($context[$key] === []) {
                    unset($context[$key]);
                }
            }
        }

        if ($this->jsonSize($context) > $maxBytes && isset($context['browser'])) {
            $context['browser'] = mb_substr((string) $context['browser'], 0, 100);
        }

        if ($this->jsonSize($context) > $maxBytes) {
            foreach (['browser', 'viewport', 'device', 'locale', 'timezone', 'client_time'] as $key) {
                unset($context[$key]);
            }
        }

        // What remains are only the small server keys.
        return $context;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function jsonSize(array $context): int
    {
        return strlen((string) json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function appVersion(): ?string
    {
        try {
            $configured = config('mixality-reporter.app_version');
            if (is_string($configured) && trim($configured) !== '') {
                return $this->clean($configured, 50);
            }

            return $this->gitHash();
        } catch (Throwable) {
            return null;
        }
    }

    private function gitHash(): ?string
    {
        $git = base_path('.git');
        $head = is_file($git.'/HEAD') ? trim((string) file_get_contents($git.'/HEAD')) : '';
        if ($head === '') {
            return null;
        }

        $hash = null;
        if (str_starts_with($head, 'ref:')) {
            $ref = trim(substr($head, 4));
            if (! preg_match('#^refs/[A-Za-z0-9._/-]+$#', $ref) || str_contains($ref, '..')) {
                return null;
            }

            if (is_file($git.'/'.$ref)) {
                $hash = trim((string) file_get_contents($git.'/'.$ref));
            } elseif (is_file($git.'/packed-refs')) {
                foreach (preg_split('/\R/', (string) file_get_contents($git.'/packed-refs')) as $line) {
                    if (preg_match('/^([0-9a-f]{40}) '.preg_quote($ref, '/').'$/', trim($line), $m)) {
                        $hash = $m[1];
                        break;
                    }
                }
            }
        } else {
            $hash = $head;
        }

        return is_string($hash) && preg_match('/^[0-9a-f]{40}$/', $hash) ? substr($hash, 0, 7) : null;
    }

    private function laravelVersion(): ?string
    {
        try {
            return $this->clean((string) app()->version(), 50);
        } catch (Throwable) {
            return null;
        }
    }

    private function packageVersion(): ?string
    {
        try {
            if (! class_exists(\Composer\InstalledVersions::class)) {
                return null;
            }
            $version = \Composer\InstalledVersions::getPrettyVersion('mixality/reporter');

            return is_string($version) && $version !== '' ? $this->clean($version, 50) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function userRole(?Authenticatable $user): ?string
    {
        $class = config('mixality-reporter.role');
        if ($user === null || ! is_string($class) || $class === '' || ! class_exists($class)) {
            return null;
        }

        try {
            $callable = app($class);
            if (! is_callable($callable)) {
                return null;
            }
            $role = $callable($user);

            return is_scalar($role) && (string) $role !== '' ? $this->clean((string) $role, 100) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Browser part: a strict whitelist, everything else is dropped.
     *
     * @return array<string, mixed>
     */
    private function clientContext(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '' || strlen($raw) > self::MAX_CLIENT_BYTES) {
            return [];
        }

        $data = json_decode($raw, true, 8);
        if (! is_array($data)) {
            return [];
        }

        $out = [];
        $limits = ['browser' => 300, 'locale' => 35, 'timezone' => 64, 'client_time' => 40];
        foreach ($limits as $key => $max) {
            if (isset($data[$key]) && is_string($data[$key]) && $this->clean($data[$key], $max) !== '') {
                $out[$key] = $this->clean($data[$key], $max);
            }
        }

        if (isset($data['viewport']) && is_string($data['viewport']) && preg_match('/^\d{1,5}x\d{1,5}$/', $data['viewport'])) {
            $out['viewport'] = $data['viewport'];
        }
        if (isset($data['device']) && in_array($data['device'], self::DEVICES, true)) {
            $out['device'] = $data['device'];
        }

        $errors = [];
        foreach (is_array($data['js_errors'] ?? null) ? array_slice(array_values($data['js_errors']), -5) : [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $errors[] = [
                'message' => $this->clean(is_scalar($item['message'] ?? null) ? (string) $item['message'] : '', 300),
                'source' => $this->source(is_scalar($item['source'] ?? null) ? (string) $item['source'] : ''),
                'line' => is_numeric($item['line'] ?? null) ? max(0, min(10000000, (int) $item['line'])) : 0,
                'at' => $this->clean(is_scalar($item['at'] ?? null) ? (string) $item['at'] : '', 40),
            ];
        }
        if ($errors !== []) {
            $out['js_errors'] = $errors;
        }

        return $out;
    }

    private function source(string $url): string
    {
        // Query and hash may carry tokens.
        return $this->clean(preg_replace('/[?#].*$/s', '', $url) ?? '', 300);
    }

    private function clean(string $value, int $max): string
    {
        $value = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $value);

        return trim(mb_substr($value, 0, $max));
    }
}
