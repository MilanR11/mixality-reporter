<?php

namespace Mixality\Reporter\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Talks to /api/v1/site/requests of the Mixality app. Never throws: every failure becomes an ApiResult.
 */
class Client
{
    private const ENDPOINT = '/api/v1/site/requests';

    /**
     * @param  array{kind: string, title: string, text: string, page_url: ?string, name: string, email: string, context?: array<string, mixed>}  $data
     * @param  list<array{name: string, content: string}>  $files  file contents already read into memory
     */
    public function submit(array $data, array $files): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        $payload = ['kind' => $data['kind'], 'title' => $data['title'], 'text' => $data['text']];
        if (! empty($data['page_url'])) {
            $payload['page_url'] = $data['page_url'];
        }
        $payload['reporter'] = ['name' => $data['name'], 'email' => $data['email']];
        $payload['files'] = array_map(
            fn (array $f) => ['name' => $f['name'], 'sha256' => hash('sha256', $f['content'])],
            $files
        );
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Context goes last. The app limits the whole payload to 64 kB: the context is the first to go.
        if (! empty($data['context'])) {
            $withContext = json_encode($payload + ['context' => $data['context']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($withContext !== false && strlen($withContext) <= Limits::MAX_PAYLOAD_BYTES) {
                $body = $withContext;
            }
        }

        if ($body === false) {
            return new ApiResult(false, errorCode: 'encoding');
        }

        try {
            $url = $this->url(self::ENDPOINT);
            $request = $this->signedRequest('POST', $url, $body);
            foreach ($files as $f) {
                $request = $request->attach('files[]', $f['content'], $f['name']);
            }

            return $this->interpret($request->post($url, ['payload' => $body]), false);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    /**
     * Latest reports of the given e-mail. A GET is safe to repeat once (with a fresh nonce and time).
     */
    public function myRequests(string $email): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        $url = $this->url(self::ENDPOINT.'?'.http_build_query(['email' => $email]));
        $result = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $result = $this->interpret($this->signedRequest('GET', $url, '')->get($url), true);
            } catch (Throwable $e) {
                $result = $this->failure($e);
            }

            if ($result->ok || ($result->status !== null && $result->status < 500 && $result->exceptionClass === null)) {
                break;
            }
        }

        return $result;
    }

    private function configured(): bool
    {
        return filled(config('mixality-reporter.url'))
            && filled(config('mixality-reporter.key'))
            && filled(config('mixality-reporter.secret'));
    }

    /**
     * Whole URL as ONE string; the path with the query is signed exactly as it is sent.
     */
    private function url(string $pathWithQuery): string
    {
        return rtrim((string) config('mixality-reporter.url'), '/').$pathWithQuery;
    }

    private function signedRequest(string $method, string $url, string $body): PendingRequest
    {
        $parts = parse_url($url);
        $pathWithQuery = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        $timestamp = (string) now()->getTimestamp();
        $nonce = Str::random(32);
        $signature = (new Signer((string) config('mixality-reporter.secret')))
            ->sign($method, $pathWithQuery, $timestamp, $nonce, $body);

        $timeout = max(1, min(10, (int) config('mixality-reporter.timeout', 10)));

        return Http::withHeaders([
            'X-Mixality-Key' => (string) config('mixality-reporter.key'),
            'X-Mixality-Timestamp' => $timestamp,
            'X-Mixality-Nonce' => $nonce,
            'X-Mixality-Signature' => $signature,
        ])->acceptJson()->asMultipart()->connectTimeout($timeout)->timeout($timeout);
    }

    private function interpret(Response $response, bool $list): ApiResult
    {
        $status = $response->status();
        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($response->successful()) {
            $requests = [];
            if ($list) {
                foreach (array_slice((array) ($json['requests'] ?? []), 0, 50) as $row) {
                    if (is_array($row)) {
                        $requests[] = $this->normalizeRow($row);
                    }
                }
            }

            return new ApiResult(true, $status, requests: $requests, duplicate: ($json['duplicate'] ?? false) === true);
        }

        $code = isset($json['error']) && is_string($json['error']) ? $json['error'] : null;
        $errors = [];
        if ($status === 422) {
            foreach ((array) ($json['errors'] ?? []) as $field => $messages) {
                $errors[(string) $field] = array_map('strval', array_values((array) $messages));
            }
        }

        return new ApiResult(false, $status, $code, $errors);
    }

    /**
     * One report of the list. Fields added in app API 0.3 (ref, updated_at, history, replies, rejection_reason)
     * may be missing in an older app: they become null / empty lists.
     *
     * @param  array<mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $history = [];
        // The app sends the oldest first: when there are too many, the newest ones stay.
        foreach (array_slice(array_values((array) ($row['history'] ?? [])), -30) as $item) {
            if (is_array($item)) {
                $history[] = [
                    'at' => (string) $this->scalar($item['at'] ?? null, 40),
                    'status' => (string) $this->scalar($item['status'] ?? null, 40),
                    'status_label' => (string) $this->scalar($item['status_label'] ?? null, 100),
                ];
            }
        }

        $replies = [];
        foreach (array_slice(array_values((array) ($row['replies'] ?? [])), -30) as $item) {
            if (is_array($item)) {
                $text = $this->scalar($item['text'] ?? null, 5000);
                if ($text !== null) {
                    $replies[] = ['at' => (string) $this->scalar($item['at'] ?? null, 40), 'text' => $text];
                }
            }
        }

        return [
            'ref' => $this->scalar($row['ref'] ?? null, 64),
            'title' => (string) ($row['title'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'status_label' => (string) ($row['status_label'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => $this->scalar($row['updated_at'] ?? null, 40),
            'history' => $history,
            'replies' => $replies,
            'rejection_reason' => $this->scalar($row['rejection_reason'] ?? null, 5000),
        ];
    }

    /**
     * Scalar value as a trimmed string cut to $max characters; anything else or an empty string is null.
     */
    private function scalar(mixed $value, int $max): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function failure(Throwable $e): ApiResult
    {
        // Only the class name is kept: messages and traces of HTTP exceptions may carry request details.
        return new ApiResult(false, exceptionClass: $e instanceof ConnectionException ? 'ConnectionException' : class_basename($e));
    }
}
