<?php

namespace Mixality\Reporter\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Mixality\Reporter\Support\ApiResult;
use Mixality\Reporter\Support\Client;
use Mixality\Reporter\Support\SentDrafts;
use Mixality\Reporter\Support\Text;
use Mixality\Reporter\Support\WindowData;
use Throwable;

/**
 * The window beside the reports: home, chat with Mixo, news, contact, agreement, order of wishes.
 * The person and the scope come from the server (auth user, gates), never from the browser. Never 500.
 */
class WindowController extends Controller
{
    /** Contact must be at hand also when the app does not answer. */
    private const CONTACT_TTL = 30 * 24 * 3600;

    /** Files of the package served to the browser (pictures of Mixo, heading font). */
    public const FILES = ['hlava.webp', 'hotovo-stoji.webp', 'hotovo.webp', 'mysli-stoji.webp', 'pismo-700.woff2', 'pismo-800.woff2', 'pismo-ext-700.woff2', 'pismo-ext-800.woff2'];

    public function __construct(private readonly Client $client)
    {
    }

    public function home(Request $request): JsonResponse
    {
        return $this->guarded($request, function (array $person, string $scope) {
            $key = 'mixality-reporter:contact:'.$scope;
            $result = $this->client->read('/home', $person['email'], $scope);
            if (! $result->ok) {
                $contact = Cache::get($key);

                // An older app does not know this address (404): the window works without the new parts.
                return ['ok' => true, 'offline' => $result->status !== 404] + WindowData::home(['contact' => is_array($contact) ? $contact : null]);
            }
            Cache::put($key, $result->data['contact'] ?? null, self::CONTACT_TTL);

            return ['ok' => true, 'offline' => false] + WindowData::home($result->data);
        });
    }

    public function chat(Request $request): JsonResponse
    {
        return $this->guarded($request, fn (array $person, string $scope) => $this->client->read('/chat', $person['email'], $scope), $this->conversation(...));
    }

    public function say(Request $request): JsonResponse
    {
        $type = $request->input('type');
        $data = match ($type) {
            'ask' => array_filter([
                'uid' => $this->match($request->input('uid'), '/^[A-Za-z0-9-]{8,64}$/'),
                'text' => $this->text($request->input('text'), 1000),
                'answer_id' => ctype_digit((string) $request->input('answer_id')) ? (int) $request->input('answer_id') : null,
                'page_url' => $this->page($request->input('page_url')),
                'page_title' => $this->text($request->input('page_title'), 255),
            ], fn ($v) => $v !== null),
            'hand' => ['id' => $this->match($request->input('id'), '/^m\d{1,18}$/')],
            'rate' => ['id' => $this->match($request->input('id'), '/^m\d{1,18}$/'), 'helpful' => $request->boolean('helpful')],
            default => null,
        };
        $valid = $type === 'ask' ? isset($data['uid']) && (isset($data['text']) || isset($data['answer_id'])) : isset($data['id']);
        if (! $valid) {
            return $this->fail('chat.empty', 422);
        }

        return $this->guarded($request, fn (array $person, string $scope) => $this->client->write('/chat', ['type' => $type, 'data' => $data, 'actor' => $person, 'scope' => $scope]), $this->conversation(...));
    }

    public function callback(Request $request): JsonResponse
    {
        $phone = $this->match(trim((string) $this->text($request->input('phone'), 30)), '/^\+?[0-9][0-9 \/().-]{6,24}$/');
        if ($phone === null) {
            return $this->fail('contact.phone_invalid', 422);
        }
        $data = array_filter(['phone' => $phone, 'note' => $this->text($request->input('note'), 500), 'page_url' => $this->page($request->input('page_url'))], fn ($v) => $v !== null);

        return $this->guarded($request, fn (array $person, string $scope) => $this->client->write('/callback', ['data' => $data, 'actor' => $person, 'scope' => $scope]), fn () => []);
    }

    public function order(Request $request): JsonResponse
    {
        $refs = array_values(array_filter((array) $request->input('refs'), fn ($r) => is_string($r) && preg_match('/^[0-9a-f]{32}$/', $r)));
        if ($refs === [] || count($refs) > 50) {
            return $this->fail('invalid', 422);
        }

        return $this->guarded($request, function (array $person, string $scope) use ($request, $refs) {
            $result = $this->client->write('/order', ['refs' => $refs, 'actor' => $person, 'scope' => $scope]);
            app(\Mixality\Reporter\Support\MyReports::class)->forgetFresh($request->user(), $person['email']);

            return $result;
        }, fn () => []);
    }

    public function agreement(Request $request): JsonResponse
    {
        return $this->guarded($request, fn (array $person, string $scope) => $this->client->read('/agreement', $person['email'], $scope), WindowData::agreement(...));
    }

    public function newsImage(Request $request, string $id)
    {
        $person = ReportController::person($request->user());
        $image = $person === null ? null : $this->client->picture('/news/'.$id.'/image', $person['email'], $this->scope());

        return $image === null ? abort(404) : ReportController::picture($image);
    }

    public function file(string $name)
    {
        abort_unless(in_array($name, self::FILES, true), 404);

        return response()->file(__DIR__.'/../../../resources/files/'.$name, [
            'Content-Type' => str_ends_with($name, '.woff2') ? 'font/woff2' : 'image/webp', 'Cache-Control' => 'private, max-age=2592000', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<string, mixed> */
    private function conversation(array $data, string $email): array
    {
        return WindowData::chat($data, SentDrafts::all($email));
    }

    private function guarded(Request $request, callable $call, ?callable $view = null): JsonResponse
    {
        try {
            $person = ReportController::person($request->user());
            if ($person === null) {
                return $this->fail('no_email', 403);
            }
            $result = $call($person, $this->scope());
            if (is_array($result)) {
                return $this->json($result, 200);
            }
            if ($result->ok) {
                return $this->json(['ok' => true] + $view($result->data, $person['email']), 200);
            }

            return $this->failure($result);
        } catch (Throwable $e) {
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);

            return $this->fail('window.unavailable', 503);
        }
    }

    private function failure(ApiResult $result): JsonResponse
    {
        Log::warning('mixality-reporter: okno zlyhalo', ['status' => $result->status, 'exception' => $result->exceptionClass]);

        return match (true) {
            $result->status === 429 => $this->fail('chat.limit', 429),
            $result->status === 409 => $this->fail('chat.off', 409),
            $result->status === 422 => $this->fail('invalid', 422),
            default => $this->fail('window.unavailable', 503),
        };
    }

    private function fail(string $key, int $status): JsonResponse
    {
        return $this->json(['ok' => false, 'message' => Text::get($key)], $status);
    }

    private function json(array $body, int $status): JsonResponse
    {
        return response()->json($body, $status)->header('Cache-Control', 'no-store, private')->header('X-Content-Type-Options', 'nosniff');
    }

    private function scope(): string
    {
        $gate = (string) config('mixality-reporter.gate_all', 'mixality-report-all');

        return $gate !== '' && Gate::allows($gate) ? 'all' : 'own';
    }

    private function text(mixed $value, int $max): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function match(mixed $value, string $pattern): ?string
    {
        return is_string($value) && preg_match($pattern, $value) ? $value : null;
    }

    /** Address of the page without the query (it may carry names or tokens). */
    private function page(mixed $value): ?string
    {
        $url = is_string($value) ? (string) strtok($value, '?#') : '';

        return strlen($url) <= 2000 && filter_var($url, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $url) ? $url : null;
    }
}
