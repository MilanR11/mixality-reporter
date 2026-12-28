<?php

namespace Mixality\Reporter\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Mixality\Reporter\Context\ContextBuilder;
use Mixality\Reporter\Support\ApiResult;
use Mixality\Reporter\Support\Client;
use Mixality\Reporter\Support\Limits;
use Mixality\Reporter\Support\MyReports;
use Mixality\Reporter\Support\SentDrafts;
use Mixality\Reporter\Support\Text;
use Mixality\Reporter\Support\Title;
use Throwable;

class ReportController extends Controller
{
    public function __construct(
        private readonly Client $client,
        private readonly ContextBuilder $context,
        private readonly MyReports $myReports,
    )
    {
    }

    public function store(Request $request): JsonResponse
    {
        try {
            return $this->handleStore($request);
        } catch (Throwable $e) {
            // The package must never take the site down; log only the class name.
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);

            return $this->json(false, Text::get('unavailable'), 503);
        }
    }

    /**
     * Page "My reports": only the shell. The list is loaded afterwards by the browser from data().
     */
    public function index(Request $request)
    {
        $this->ensureEnabled();

        return response()->view('mixality-reporter::my-reports', [
            'error' => $this->reporter($request->user()) === null ? Text::get('no_email') : null,
            'backUrl' => url()->previous() === $request->fullUrl() ? url('/') : url()->previous(),
        ]);
    }

    /**
     * JSON of the list for the button and the page. Never 500; the app is called at most once per 15 minutes per user.
     */
    public function data(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        try {
            $reporter = $this->reporter($request->user());
            if ($reporter === null) {
                return $this->noStore(response()->json(['ok' => false, 'message' => Text::get('no_email'), 'requests' => [], 'new_count' => 0], 403));
            }

            $data = $this->myReports->present($request->user(), $reporter['email'], $this->scope());
        } catch (Throwable $e) {
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);
            $data = ['ok' => false, 'stale' => false, 'message' => Text::get('my_reports.unavailable'), 'requests' => [], 'new_count' => 0];
        }

        return $this->noStore(response()->json($data, $data['ok'] ? 200 : 503));
    }

    /**
     * The user has opened the list: everything in it counts as seen.
     */
    public function seen(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        try {
            $reporter = $this->reporter($request->user());
            if ($reporter !== null) {
                $this->myReports->markSeen($request->user(), $reporter['email'], $this->scope());
            }
        } catch (Throwable $e) {
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);
        }

        return $this->noStore(response()->json(['ok' => true]));
    }

    /**
     * One request with its cards (opened from the list or from a link in an e-mail).
     */
    public function detail(Request $request, string $ref): JsonResponse
    {
        $this->ensureEnabled();

        try {
            $reporter = $this->reporter($request->user());
            if ($reporter === null) {
                return $this->noStore($this->json(false, Text::get('no_email'), 403));
            }

            $result = $this->client->detail($ref, $reporter['email'], $this->scope());
            if ($result->ok) {
                // back to the list after a detail = fresh list (the step may have changed meanwhile)
                $this->myReports->forgetFresh($request->user(), $reporter['email']);

                return $this->noStore(response()->json(['ok' => true, 'request' => $this->myReports->viewDetail($result->request)]));
            }
            $this->logFailure($result);

            return $this->noStore($this->threadFailure($result));
        } catch (Throwable $e) {
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);

            return $this->noStore($this->json(false, Text::get('thread.unavailable'), 503));
        }
    }

    /**
     * Answer of the logged-in person to a request: message, answer to a question, decision on an offer.
     * Actor and scope come from the server (auth user, gates), never from the browser. The app decides what is allowed.
     */
    public function action(Request $request, string $ref): JsonResponse
    {
        $this->ensureEnabled();

        try {
            $reporter = $this->reporter($request->user());
            if ($reporter === null) {
                return $this->noStore($this->json(false, Text::get('no_email'), 403));
            }

            $input = $this->actionInput($request);
            [$files, $fileErrors] = $this->files($request);
            if ($input === null || $fileErrors !== []) {
                return $this->noStore($this->json(false, Text::get('invalid'), 422, $fileErrors));
            }

            $result = $this->client->action($ref, $input + ['actor' => $reporter, 'scope' => $this->scope()], $files);
            if ($result->ok) {
                $this->myReports->forgetFresh($request->user(), $reporter['email']);

                return $this->noStore(response()->json(['ok' => true, 'request' => $this->myReports->viewDetail($result->request)]));
            }
            $this->logFailure($result);

            return $this->noStore($this->threadFailure($result));
        } catch (Throwable $e) {
            Log::warning('mixality-reporter: neočakávaná chyba', ['exception' => class_basename($e)]);

            return $this->noStore($this->json(false, Text::get('thread.failed'), 503));
        }
    }

    /**
     * Picture of a card, passed on from the app. Never served as anything but an image (sandbox, nosniff).
     */
    public function image(Request $request, string $ref, string $id)
    {
        $this->ensureEnabled();

        $reporter = $this->reporter($request->user());
        $image = $reporter === null ? null : $this->client->image($ref, $id, $reporter['email'], $this->scope());
        if ($image === null) {
            abort(404);
        }

        return self::picture($image);
    }

    /** @param  array{body: string, type: string}  $image */
    public static function picture(array $image)
    {
        return response($image['body'], 200, [
            'Content-Type' => $image['type'],
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'Content-Disposition' => 'inline',
        ]);
    }

    /**
     * "all" only for the gate mixality-report-all of the site; the browser cannot choose it.
     */
    private function scope(): string
    {
        $gate = (string) config('mixality-reporter.gate_all', 'mixality-report-all');

        return $gate !== '' && Gate::allows($gate) ? 'all' : 'own';
    }

    /**
     * @return array{type: string, card_id?: string, data: array<string, string>}|null
     */
    private function actionInput(Request $request): ?array
    {
        $type = $request->input('type');
        if (! is_string($type) || ! preg_match('/^[a-z_]{1,40}$/', $type)) {
            return null;
        }

        $data = [];
        foreach (['text' => Limits::MAX_TEXT, 'option' => 64, 'other_text' => Limits::MAX_TEXT, 'comment' => Limits::MAX_TEXT] as $field => $max) {
            $value = $request->input($field);
            if (is_string($value) && trim($value) !== '') {
                if (mb_strlen(trim($value)) > $max) {
                    return null;
                }
                $data[$field] = trim($value);
            }
        }

        $input = ['type' => $type];
        $card = $request->input('card_id');
        if (is_string($card) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $card)) {
            $input['card_id'] = $card;
        }
        $input['data'] = $data;

        return $input;
    }

    private function threadFailure(ApiResult $result): JsonResponse
    {
        return match (true) {
            $result->notConfigured => $this->json(false, Text::get('not_configured'), 503),
            $result->status === 404 => $this->json(false, Text::get('thread.not_found'), 404),
            $result->status === 409 => $this->json(false, Text::get('thread.closed'), 409),
            $result->status === 422 => $this->json(false, Text::get('invalid'), 422, $this->fieldErrors($result->errors)),
            $result->status === 429 => $this->json(false, Text::get('rate_limited'), 429),
            $result->status === 401 => $this->json(false, Text::get('link_misconfigured'), 502),
            default => $this->json(false, Text::get('thread.unavailable'), 503),
        };
    }

    private function ensureEnabled(): void
    {
        if (! config('mixality-reporter.my_reports')) {
            abort(404);
        }
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'no-store, private')->header('X-Content-Type-Options', 'nosniff');
    }

    private function handleStore(Request $request): JsonResponse
    {
        // Reporter identity comes only from the logged-in user, never from the form.
        $reporter = $this->reporter($request->user());
        if ($reporter === null) {
            return $this->json(false, Text::get('no_email'), 403);
        }

        [$data, $files, $errors] = $this->validated($request);
        if ($errors !== []) {
            return $this->json(false, Text::get('invalid'), 422, $errors);
        }

        $context = $this->context->build($request, $request->user());

        $result = $this->client->submit($data + $reporter + ['context' => $context], $files);

        if ($result->ok) {
            SentDrafts::add($reporter['email'], $request->input('draft'));
            if (config('mixality-reporter.my_reports')) {
                $this->myReports->forgetFresh($request->user(), $reporter['email']);
            }

            return $result->duplicate
                ? $this->json(true, Text::get('duplicate'), 200)
                : $this->json(true, Text::get('success'), 201);
        }

        $this->logFailure($result);
        [$status, $message, $fieldErrors] = $this->describe($result);

        return $this->json(false, $message, $status, $fieldErrors);
    }

    /**
     * @return array{name: string, email: string}|null
     */
    private function reporter(?Authenticatable $user): ?array
    {
        return self::person($user);
    }

    /** @return array{name: string, email: string}|null */
    public static function person(?Authenticatable $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $email = trim((string) data_get($user, 'email'));
        if ($email === '') {
            return null;
        }

        $name = trim((string) data_get($user, 'name'));

        return [
            'name' => mb_substr($name !== '' ? $name : $email, 0, 255),
            'email' => $email,
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array{name: string, content: string}>, 2: array<string, list<string>>}
     */
    private function validated(Request $request): array
    {
        $errors = [];

        $kind = (string) $request->input('kind');
        if (! in_array($kind, Limits::KINDS, true)) {
            $errors['kind'][] = Text::get('validation.kind_invalid');
        }

        $title = trim((string) $request->input('title'));
        if ($title === '') {
            $title = Title::from((string) $request->input('text'));
        }
        if (mb_strlen($title) > Limits::MAX_TITLE) {
            $errors['title'][] = Text::get('validation.title_max', ['max' => Limits::MAX_TITLE]);
        }

        $text = (string) $request->input('text');
        if (trim($text) === '') {
            $errors['text'][] = Text::get('validation.text_required');
        } elseif (mb_strlen($text) > Limits::MAX_TEXT) {
            $errors['text'][] = Text::get('validation.text_max', ['max' => Limits::MAX_TEXT]);
        }

        $pageUrl = trim((string) $request->input('page_url'));
        if (! $this->validUrl($pageUrl)) {
            $pageUrl = $this->validUrl($request->headers->get('referer') ?? '') ? $request->headers->get('referer') : null;
        }

        [$files, $fileErrors] = $this->files($request);

        return [
            ['kind' => $kind, 'title' => $title, 'text' => $text, 'page_url' => $pageUrl, 'urgent' => $kind === 'bug' && $request->boolean('urgent')],
            $files,
            $errors + $fileErrors,
        ];
    }

    /**
     * @return array{0: list<array{name: string, content: string}>, 1: array<string, list<string>>}
     */
    private function files(Request $request): array
    {
        $uploaded = $request->file('files') ?? [];
        $uploaded = is_array($uploaded) ? array_values($uploaded) : [$uploaded];
        $uploaded = array_values(array_filter($uploaded, fn ($f) => $f instanceof UploadedFile));

        $errors = [];
        $files = [];

        if (count($uploaded) > Limits::MAX_FILES) {
            $errors['files'][] = Text::get('validation.files_max', ['max' => Limits::MAX_FILES]);

            return [[], $errors];
        }

        $total = 0;
        foreach ($uploaded as $file) {
            $name = $this->fileName($file);

            if (! $file->isValid()) {
                $errors['files'][] = Text::get('validation.file_invalid', ['name' => $name]);

                continue;
            }

            $size = (int) $file->getSize();
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if ($size > Limits::MAX_FILE_BYTES) {
                $errors['files'][] = Text::get('validation.file_size', ['name' => $name, 'max' => Limits::MAX_FILE_BYTES / 1024 / 1024]);

                continue;
            }
            if (! in_array($extension, Limits::EXTENSIONS, true)) {
                $errors['files'][] = Text::get('validation.file_type', ['name' => $name]);

                continue;
            }

            $content = (string) file_get_contents($file->getRealPath());
            if ($this->looksLikeSvgOrHtml($content)) {
                $errors['files'][] = Text::get('validation.file_content', ['name' => $name]);

                continue;
            }

            $total += strlen($content);
            $files[] = ['name' => $name, 'content' => $content];
        }

        if ($total > Limits::MAX_TOTAL_BYTES) {
            $errors['files'][] = Text::get('validation.files_total', ['max' => Limits::MAX_TOTAL_BYTES / 1024 / 1024]);
        }

        return [$files, $errors];
    }

    /**
     * Base name without control characters, at most 200 characters, extension kept.
     */
    private function fileName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name));

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($name === '' || $name === '.'.$extension) {
            $name = 'priloha'.($extension !== '' ? '.'.$extension : '');
        }

        if (mb_strlen($name) > Limits::MAX_FILE_NAME) {
            $suffix = $extension !== '' ? '.'.$extension : '';
            $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, Limits::MAX_FILE_NAME - mb_strlen($suffix)).$suffix;
        }

        return $name;
    }

    private function looksLikeSvgOrHtml(string $content): bool
    {
        $head = strtolower(substr($content, 0, 4096));

        if (preg_match('/<\s*(svg|html|!doctype\s+html)\b/', $head)) {
            return true;
        }

        if (function_exists('finfo_buffer')) {
            $mime = (string) finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $content);

            return in_array($mime, ['image/svg+xml', 'text/html'], true);
        }

        return false;
    }

    private function validUrl(string $url): bool
    {
        if ($url === '' || strlen($url) > Limits::MAX_URL) {
            return false;
        }

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Maps a failure to [http status, Slovak message, field errors]. Never 500 and never raw app text.
     *
     * @return array{0: int, 1: string, 2: array<string, list<string>>}
     */
    private function describe(ApiResult $result): array
    {
        if ($result->notConfigured) {
            return [503, Text::get('not_configured'), []];
        }

        return match (true) {
            $result->status === 401 => [502, Text::get('link_misconfigured'), []],
            $result->status === 422 => [422, Text::get('invalid'), $this->fieldErrors($result->errors)],
            $result->status === 429 && $result->errorCode === 'site_storage_limit' => [429, Text::get('storage_limit'), []],
            $result->status === 429 => [429, Text::get('rate_limited'), []],
            // No answer at all (timeout, connection): the report may have arrived; the app discards a repeat.
            $result->status === null && $result->exceptionClass === 'ConnectionException' => [503, Text::get('no_response'), []],
            default => [503, Text::get('unavailable'), []],
        };
    }

    /**
     * Texts of the app are not passed on; only the names of the fields are mapped to Slovak.
     *
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function fieldErrors(array $errors): array
    {
        $out = [];
        foreach (array_keys($errors) as $field) {
            $key = str_starts_with($field, 'files.') ? 'file' : str_replace('.', '_', $field);
            $label = Text::get('fields.'.$key);
            $label = str_starts_with($label, 'fields.') ? Text::get('validation.generic') : $label;
            $out[$field] = [$label.': '.Text::get('validation.generic')];
        }

        return $out;
    }

    private function logFailure(ApiResult $result): void
    {
        $code = $result->errorCode !== null && preg_match('/^[a-z_]{1,40}$/', $result->errorCode) ? $result->errorCode : null;

        // Status, error code and exception class only: no messages, headers, payload or secret.
        Log::warning('mixality-reporter: odoslanie zlyhalo', [
            'status' => $result->status,
            'error' => $code,
            'exception' => $result->exceptionClass,
            'not_configured' => $result->notConfigured,
        ]);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    private function json(bool $ok, string $message, int $status, array $errors = []): JsonResponse
    {
        $body = ['ok' => $ok, 'message' => $message];
        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
