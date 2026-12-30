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
    private const SITE = '/api/v1/site';

    private const ENDPOINT = self::SITE.'/requests';

    public const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    /** Fields every card may have; the rest depends on its type (CARD_FIELDS). */
    private const CARD_COMMON = ['id' => 64, 'type' => 40, 'at' => 40, 'author' => 255, 'state' => 20, 'fallback_text' => 5000];

    private const CARD_FIELDS = [
        'message' => ['text' => 5000],
        'question' => ['text' => 5000, 'answer' => 5000, 'answered_by' => 255],
        'offer' => ['text' => 5000, 'price' => 20, 'hours' => 100],
        'reply_box' => [],
    ];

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
        if (! empty($data['urgent'])) {
            $payload['urgent'] = true;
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
    public function myRequests(string $email, string $scope = 'own'): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        $url = $this->url(self::ENDPOINT.'?'.http_build_query(self::viewer($email, $scope)));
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

    /**
     * One request with its cards. $ref is checked by the caller (32 hex chars).
     */
    public function detail(string $ref, string $email, string $scope): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        try {
            $url = $this->url(self::ENDPOINT.'/'.$ref.'?'.http_build_query(self::viewer($email, $scope)));

            return $this->interpret($this->signedRequest('GET', $url, '')->get($url), false, true);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    /**
     * Answer of a person of the site (message, answer to a question, decision on an offer). Sent once, never repeated:
     * a repeat could post the message twice.
     *
     * @param  array{type: string, card_id?: string, data: array<string, mixed>, actor: array{name: string, email: string}, scope: string}  $payload
     * @param  list<array{name: string, content: string}>  $files
     */
    public function action(string $ref, array $payload, array $files): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        $payload['files'] = array_map(fn (array $f) => ['name' => $f['name'], 'sha256' => hash('sha256', $f['content'])], $files);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false || strlen($body) > Limits::MAX_PAYLOAD_BYTES) {
            return new ApiResult(false, errorCode: 'encoding');
        }

        try {
            $url = $this->url(self::ENDPOINT.'/'.$ref.'/actions');
            $request = $this->signedRequest('POST', $url, $body);
            foreach ($files as $f) {
                $request = $request->attach('files[]', $f['content'], $f['name']);
            }

            return $this->interpret($request->post($url, ['payload' => $body]), false, true);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    /**
     * Picture of a card. Only a real png/jpeg/webp (type from the content, not from the app's header), at most 10 MB.
     *
     * @return array{body: string, type: string}|null
     */
    public function image(string $ref, string $id, string $email, string $scope): ?array
    {
        return $this->picture('/requests/'.$ref.'/images/'.rawurlencode($id), $email, $scope);
    }

    /**
     * @return array{body: string, type: string}|null
     */
    public function picture(string $path, string $email, string $scope): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $url = $this->url(self::SITE.$path.'?'.http_build_query(self::viewer($email, $scope)));
            $response = $this->signedRequest('GET', $url, '')->get($url);
        } catch (Throwable) {
            return null;
        }

        $body = $response->successful() ? $response->body() : '';
        if ($body === '' || strlen($body) > self::MAX_IMAGE_BYTES) {
            return null;
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);

        return in_array($type, self::IMAGE_TYPES, true) ? ['body' => $body, 'type' => $type] : null;
    }

    /** Part of the window (home, chat, agreement): signed GET, one try. */
    public function read(string $path, string $email, string $scope): ApiResult
    {
        return $this->window('GET', $path.'?'.http_build_query(self::viewer($email, $scope)), '');
    }

    /** @param  array<string, mixed>  $payload  with actor and scope from the server */
    public function write(string $path, array $payload): ApiResult
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $body === false ? new ApiResult(false, errorCode: 'encoding') : $this->window('POST', $path, $body);
    }

    private function window(string $method, string $path, string $body): ApiResult
    {
        if (! $this->configured()) {
            return new ApiResult(false, notConfigured: true);
        }

        try {
            $url = $this->url(self::SITE.$path);
            $request = $this->signedRequest($method, $url, $body);
            $response = $method === 'GET' ? $request->get($url) : $request->post($url, ['payload' => $body]);
            $json = $response->json();

            return new ApiResult($response->successful() && is_array($json), $response->status(), data: is_array($json) ? $json : []);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    /**
     * Query of the viewer. "own" is the app's default and is not sent (same signed URL as package 0.3).
     *
     * @return array{email: string, scope?: string}
     */
    private static function viewer(string $email, string $scope): array
    {
        return $scope === 'all' ? ['email' => $email, 'scope' => 'all'] : ['email' => $email];
    }

    /**
     * Error of the site (see ErrorReporter). Sent once, short timeout; the answer does not matter.
     *
     * @param  array<string, mixed>  $error
     */
    public function error(array $error): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $body = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($body === false) {
            return false;
        }

        try {
            $url = $this->url('/api/v1/site/errors');

            return $this->signedRequest('POST', $url, $body)->timeout(3)->connectTimeout(3)
                ->post($url, ['payload' => $body])->successful();
        } catch (Throwable) {
            return false;
        }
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

    private function interpret(Response $response, bool $list, bool $detail = false): ApiResult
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

            if ($detail) {
                if (! is_array($json['request'] ?? null)) {
                    return new ApiResult(false, $status, 'invalid_response');
                }
                $row = $this->normalizeRow($json['request']);
                $row['cards'] = [];
                foreach (array_slice(array_values((array) ($json['request']['cards'] ?? [])), 0, 100) as $card) {
                    if (is_array($card) && ($normalized = $this->normalizeCard($card)) !== null) {
                        $row['cards'][] = $normalized;
                    }
                }

                return new ApiResult(true, $status, request: $row);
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
            // package 0.7.2: when it was finished or rejected; an older app does not send it
            'finished_at' => $this->scalar($row['finished_at'] ?? null, 40),
            'history' => $history,
            'replies' => $replies,
            'rejection_reason' => $this->scalar($row['rejection_reason'] ?? null, 5000),
            // package 0.4 (app API with cards); missing in an older app
            'step' => $this->scalar($row['step'] ?? null, 40),
            'timeline' => $this->normalizeTimeline($row['timeline'] ?? null),
            'reporter_name' => $this->scalar($row['reporter_name'] ?? null, 255),
            'needs_action' => ($row['needs_action'] ?? false) === true,
            'archived' => ($row['archived'] ?? false) === true,
            // package 0.6
            'number' => is_int($row['number'] ?? null) ? $row['number'] : null,
            'kind' => $this->scalar($row['kind'] ?? null, 20),
            'urgent' => ($row['urgent'] ?? false) === true,
            'rank' => is_int($row['rank'] ?? null) ? $row['rank'] : null,
            'ask_works' => ($row['ask_works'] ?? false) === true,
            'cards_count' => is_int($row['cards_count'] ?? null) ? max(0, $row['cards_count']) : null,
        ];
    }

    /**
     * @return list<array{key: string, label: string, icon: string, at: ?string, done: bool, current: bool}>
     */
    private function normalizeTimeline(mixed $timeline): array
    {
        $out = [];
        foreach (array_slice(array_values(is_array($timeline) ? $timeline : []), 0, 10) as $step) {
            if (is_array($step) && ($key = $this->scalar($step['key'] ?? null, 40)) !== null) {
                $out[] = [
                    'key' => $key,
                    'label' => (string) $this->scalar($step['label'] ?? null, 100),
                    'icon' => (string) $this->scalar($step['icon'] ?? null, 40),
                    'at' => $this->scalar($step['at'] ?? null, 40),
                    'done' => ($step['done'] ?? false) === true,
                    'current' => ($step['current'] ?? false) === true,
                ];
            }
        }

        return $out;
    }

    /**
     * Only the known fields of the card's type; an unknown type keeps the common fields (shown as fallback_text).
     *
     * @param  array<mixed>  $card
     * @return array<string, mixed>|null
     */
    private function normalizeCard(array $card): ?array
    {
        $out = [];
        foreach (self::CARD_COMMON as $field => $max) {
            $out[$field] = $this->scalar($card[$field] ?? null, $max);
        }
        if ($out['id'] === null || $out['type'] === null) {
            return null;
        }

        foreach (self::CARD_FIELDS[$out['type']] ?? [] as $field => $max) {
            $out[$field] = $this->scalar($card[$field] ?? null, $max);
        }
        // the original report is drawn collapsed; any other value is dropped
        if (($card['section'] ?? null) === 'original') {
            $out['section'] = 'original';
        }
        if (in_array($out['type'], ['message', 'question', 'offer'], true)) {
            $out['images'] = [];
            foreach (array_slice(array_values((array) ($card['images'] ?? [])), 0, 10) as $image) {
                $id = is_array($image) ? $this->scalar($image['id'] ?? null, 40) : null;
                if ($id !== null && preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
                    $out['images'][] = ['id' => $id, 'name' => (string) $this->scalar($image['name'] ?? null, 200)];
                }
            }
        }
        if ($out['type'] === 'question') {
            $out['allow_other'] = ($card['allow_other'] ?? false) === true;
            $out['options'] = [];
            foreach (array_slice(array_values((array) ($card['options'] ?? [])), 0, 20) as $option) {
                $id = is_array($option) ? $this->scalar($option['id'] ?? null, 64) : null;
                if ($id !== null) {
                    $out['options'][] = ['id' => $id, 'label' => (string) $this->scalar($option['label'] ?? null, 500)];
                }
            }
        }

        return $out;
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
