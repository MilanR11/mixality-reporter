<?php

namespace Mixality\Reporter\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "My reports" of one logged-in user: list from the Mixality app kept in the cache of the site,
 * back-off after a failure and the state "what the user has already seen".
 *
 * Cache keys are per user (id + e-mail), so one user never sees the copy of another.
 */
class MyReports
{
    /** Lifetime of a fresh copy and the pause before the next call after a failure or 429 (seconds). */
    /** Short: the list must not show an old step for long (the detail is always fresh). */
    public const TTL = 60;

    /** After 429 from the app the list waits longer (the app asked to slow down). */
    public const PAUSE_TTL = 15 * 60;

    /** The last known copy is kept for this long to show it when the app does not answer (seconds). */
    private const LAST_TTL = 30 * 24 * 3600;

    /** A change this close to the creation of a report is not counted as news (the app saves files and thread right after). */
    private const CREATION_GRACE = 60;

    private const MAX_SEEN = 300;

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @return array{ok: bool, stale: bool, message: ?string, requests: list<array<string, mixed>>, new_count: int}
     */
    public function present(Authenticatable $user, string $email, string $scope = 'own'): array
    {
        $loaded = $this->load($user, $email, $scope);
        if ($loaded['requests'] === null) {
            return ['ok' => false, 'stale' => false, 'message' => Text::get($loaded['message'] ?? 'my_reports.unavailable'), 'requests' => [], 'new_count' => 0];
        }

        $seen = $this->seen($user, $email);
        $rows = [];
        $count = 0;
        foreach ($loaded['requests'] as $row) {
            $isNew = $this->isNew($row, $seen);
            $count += $isNew ? 1 : 0;
            $rows[] = $this->view($row, $isNew);
        }

        return [
            'ok' => true,
            'stale' => $loaded['stale'],
            'message' => $loaded['stale'] ? Text::get('my_reports.stale') : null,
            'requests' => $rows,
            'new_count' => $count,
        ];
    }

    /**
     * Marks everything in the last known copy as seen (the user has just opened the list).
     */
    public function markSeen(Authenticatable $user, string $email, string $scope = 'own'): void
    {
        $copy = Cache::get($this->key('last', $user, $email, $scope));
        if (! is_array($copy) || ! is_array($copy['requests'] ?? null)) {
            return;
        }

        $seen = $this->seen($user, $email);
        foreach ($copy['requests'] as $row) {
            if (($row['ref'] ?? null) !== null && ($row['updated_at'] ?? null) !== null) {
                // Re-insert at the end, so the oldest entries are the ones that get cut.
                unset($seen[$row['ref']]);
                $seen[$row['ref']] = $row['updated_at'];
            }
        }

        Cache::forever($this->key('seen', $user, $email), array_slice($seen, -self::MAX_SEEN, null, true));
    }

    /**
     * After a new report the list must be fetched again (the pause after a failure stays).
     */
    public function forgetFresh(Authenticatable $user, string $email): void
    {
        try {
            foreach (['own', 'all'] as $scope) {
                Cache::forget($this->key('fresh', $user, $email, $scope));
            }
        } catch (Throwable) {
            // The cache must never break sending of a report.
        }
    }

    /**
     * @return array{requests: ?list<array<string, mixed>>, stale: bool, message: ?string}
     */
    private function load(Authenticatable $user, string $email, string $scope): array
    {
        $fresh = Cache::get($this->key('fresh', $user, $email, $scope));
        if (is_array($fresh) && is_array($fresh['requests'] ?? null)) {
            return ['requests' => $fresh['requests'], 'stale' => false, 'message' => null];
        }

        $last = Cache::get($this->key('last', $user, $email, $scope));
        $lastRows = is_array($last) && is_array($last['requests'] ?? null) ? $last['requests'] : null;

        // Pause after a failure or 429: the app is not called, the last known copy is shown.
        $pause = Cache::get($this->key('pause', $user, $email, $scope));
        if ($pause !== null) {
            return ['requests' => $lastRows, 'stale' => $lastRows !== null, 'message' => is_string($pause) ? $pause : 'my_reports.unavailable'];
        }

        try {
            $result = $this->client->myRequests($email, $scope);
        } catch (Throwable) {
            $result = new ApiResult(false, exceptionClass: 'Throwable');
        }

        if ($result->ok) {
            $copy = ['at' => now()->getTimestamp(), 'requests' => $result->requests];
            Cache::put($this->key('fresh', $user, $email, $scope), $copy, self::TTL);
            Cache::put($this->key('last', $user, $email, $scope), $copy, self::LAST_TTL);
            Cache::forget($this->key('pause', $user, $email, $scope));

            return ['requests' => $result->requests, 'stale' => false, 'message' => null];
        }

        $this->logFailure($result);
        $message = $this->messageKey($result);
        // Also for 429: the next try is at the earliest in 15 minutes.
        Cache::put($this->key('pause', $user, $email, $scope), $message, self::PAUSE_TTL);

        return ['requests' => $lastRows, 'stale' => $lastRows !== null, 'message' => $message];
    }

    private function messageKey(ApiResult $result): string
    {
        return match (true) {
            $result->notConfigured => 'not_configured',
            $result->status === 401 => 'link_misconfigured',
            default => 'my_reports.unavailable',
        };
    }

    private function logFailure(ApiResult $result): void
    {
        $code = $result->errorCode !== null && preg_match('/^[a-z_]{1,40}$/', $result->errorCode) ? $result->errorCode : null;

        // Status, error code and exception class only: no messages, headers, payload or secret.
        Log::warning('mixality-reporter: načítanie hlásení zlyhalo', [
            'status' => $result->status,
            'error' => $code,
            'exception' => $result->exceptionClass,
            'not_configured' => $result->notConfigured,
        ]);
    }

    /**
     * @return array<string, string>  ref => updated_at the user has seen
     */
    private function seen(Authenticatable $user, string $email): array
    {
        $seen = Cache::get($this->key('seen', $user, $email));

        return is_array($seen) ? $seen : [];
    }

    /**
     * News = the app reports a change (updated_at) newer than what the user has seen. A report the user has
     * never seen in the list counts from its creation, so the user's own fresh reports are not "news".
     * Without ref or updated_at (older app) nothing is counted.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $seen
     */
    private function isNew(array $row, array $seen): bool
    {
        $ref = $row['ref'] ?? null;
        $updated = $this->timestamp($row['updated_at'] ?? null);
        if ($ref === null || $updated === null) {
            return false;
        }

        if (isset($seen[$ref])) {
            $base = $this->timestamp($seen[$ref]);

            return $base === null || $updated > $base;
        }

        $created = $this->timestamp($row['created_at'] ?? null);

        return $created !== null && $updated > $created + self::CREATION_GRACE;
    }

    private function timestamp(mixed $value): ?int
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->getTimestamp();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Row for the browser: dates already formatted in the time zone of the site (the raw text is not sent).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function view(array $row, bool $isNew): array
    {
        return [
            'ref' => $row['ref'] ?? null,
            'title' => $row['title'] ?? '',
            'status' => $row['status'] ?? '',
            'status_label' => $row['status_label'] ?? '',
            'created' => $this->format($row['created_at'] ?? null),
            'updated' => $this->format($row['updated_at'] ?? null),
            'history' => array_map(fn (array $h) => [
                'at' => $this->format($h['at'] ?? null),
                'status_label' => $h['status_label'] !== '' ? $h['status_label'] : ($h['status'] ?? ''),
            ], (array) ($row['history'] ?? [])),
            'replies' => array_map(fn (array $r) => [
                'at' => $this->format($r['at'] ?? null),
                'text' => $r['text'],
            ], (array) ($row['replies'] ?? [])),
            'rejection_reason' => $row['rejection_reason'] ?? null,
            'is_new' => $isNew,
            'step' => $row['step'] ?? null,
            'timeline' => $this->viewTimeline((array) ($row['timeline'] ?? [])),
            'reporter_name' => $row['reporter_name'] ?? null,
            'needs_action' => ($row['needs_action'] ?? false) === true,
            'archived' => ($row['archived'] ?? false) === true,
            'updated_day' => When::day($row['updated_at'] ?? null),
            'finished_day' => When::day($row['finished_at'] ?? null),
            // an older app: the last change is the closest thing to the day of finishing
            'finished_ts' => $this->timestamp($row['finished_at'] ?? $row['updated_at'] ?? null),
            'number' => $row['number'] ?? null,
            'kind' => $row['kind'] ?? null,
            'urgent' => ($row['urgent'] ?? false) === true,
            'rank' => $row['rank'] ?? null,
            'ask_works' => ($row['ask_works'] ?? false) === true,
        ];
    }

    /**
     * One request with cards, dates formatted for the site. Not cached: it is opened on a click.
     *
     * @param  array<string, mixed>  $request  normalized by Client
     * @return array<string, mixed>
     */
    public function viewDetail(array $request): array
    {
        $view = $this->view($request, false);
        $view['cards'] = array_map(function (array $card) {
            $card['at'] = $this->format($card['at'] ?? null);

            return $card;
        }, (array) ($request['cards'] ?? []));

        return $view;
    }

    /**
     * @param  array<int, array<string, mixed>>  $timeline
     * @return list<array<string, mixed>>
     */
    private function viewTimeline(array $timeline): array
    {
        return array_values(array_map(fn (array $step) => ['at' => $this->format($step['at'] ?? null)] + $step, $timeline));
    }

    private function format(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->setTimezone((string) (config('mixality-reporter.timezone') ?: config('app.timezone')))->format('d.m.Y H:i');
        } catch (Throwable) {
            return '';
        }
    }

    private function key(string $part, Authenticatable $user, string $email, string $scope = 'own'): string
    {
        // "own" keeps the key of package 0.3 (no cache is lost on update); "all" has its own copy.
        return 'mixality-reporter:my:'.$part.':'.$user->getAuthIdentifier().':'.sha1(strtolower($email)).($scope === 'all' ? ':all' : '');
    }
}
