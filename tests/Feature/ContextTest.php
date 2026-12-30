<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mixality\Reporter\Tests\Fixtures\NullRole;
use Mixality\Reporter\Tests\Fixtures\PageController;
use Mixality\Reporter\Tests\Fixtures\ReporterRole;
use Mixality\Reporter\Tests\Fixtures\ThrowingRole;
use Mixality\Reporter\Tests\TestCase;
use RuntimeException;

class ContextTest extends TestCase
{
    private string $log;

    protected function setUp(): void
    {
        parent::setUp();

        $this->allowReporting();
        Http::fake(['*' => Http::response(['request' => ['title' => 'x', 'status' => 'received', 'status_label' => 'Prijatá', 'created_at' => '2026-12-13T12:00:00+00:00']], 201)]);

        $this->log = sys_get_temp_dir().'/mxr-test-'.uniqid().'.log';
        config(['logging.default' => 'mxr', 'logging.channels.mxr' => ['driver' => 'single', 'path' => $this->log]]);

        Route::middleware('web')->get('/stranka', [PageController::class, 'show'])->name('tajna.stranka.x');
        Route::middleware('web')->get('/boom', [PageController::class, 'boom'])->name('boom');
        Route::middleware('web')->get('/closure', fn () => \Illuminate\Support\Facades\Blade::render('<x-mixality-reporter::button />'))->name('closure.page');
        Route::middleware('web')->get('/mixality-reporter/x', fn () => \Illuminate\Support\Facades\Blade::render('<x-mixality-reporter::button />'))->name('mixality-reporter.x');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        @unlink($this->log);

        parent::tearDown();
    }

    private function user(int $id = 1, string $email = 'jana@firma.sk'): Authenticatable
    {
        $user = $this->reporterUser($email);
        $user->forceFill(['id' => $id]);

        return $user;
    }

    private function form(array $extra = []): array
    {
        return $extra + ['kind' => 'bug', 'title' => 'Nefunguje formulár', 'text' => 'Popis chyby', 'page_url' => 'https://web.sk/x'];
    }

    private function pageToken(Authenticatable $user, string $uri = '/stranka'): ?string
    {
        $html = $this->actingAs($user)->get($uri)->assertOk()->getContent();

        return preg_match('/data-page-ctx="([^"]+)"/', $html, $m) ? html_entity_decode($m[1]) : null;
    }

    /** @return array<string, mixed>|null */
    private function sentContext(): ?array
    {
        $payload = null;
        Http::assertSent(function (Request $request) use (&$payload) {
            foreach ($request->data() as $part) {
                if ($part['name'] === 'payload') {
                    $payload = json_decode($part['contents'], true);
                }
            }

            return true;
        });

        return $payload['context'] ?? null;
    }

    private function rawBody(): string
    {
        $body = '';
        Http::assertSent(function (Request $request) use (&$body) {
            foreach ($request->data() as $part) {
                $body .= (string) $part['contents'];
            }

            return true;
        });

        return $body;
    }

    private function submit(Authenticatable $user, array $extra = [], array $headers = [])
    {
        return $this->actingAs($user)->withHeaders($headers)->postJson('/mixality-reporter', $this->form($extra));
    }

    public function test_route_and_action_of_the_page_come_from_the_encrypted_field(): void
    {
        $user = $this->user();
        $html = $this->actingAs($user)->get('/stranka')->getContent();
        $this->assertStringNotContainsString('tajna.stranka.x', $html);
        $this->assertStringNotContainsString('PageController', $html);
        $token = $this->pageToken($user);
        $this->assertNotNull($token);

        $this->submit($user, ['page_ctx' => $token])->assertCreated();

        $context = $this->sentContext();
        $this->assertSame('tajna.stranka.x', $context['route']);
        $this->assertSame(PageController::class.'@show', $context['action']);
        $this->assertSame('GET', $context['method']);
        $this->assertSame(app()->version(), $context['laravel_version']);
        $this->assertSame(PHP_VERSION, $context['php_version']);
        $this->assertArrayHasKey('package_version', $context);
        $this->assertSame(['route', 'action', 'method', 'laravel_version', 'php_version'], array_slice(array_keys($context), 0, 5));
    }

    public function test_forged_or_foreign_page_field_is_left_out(): void
    {
        $owner = $this->user(1);
        $valid = $this->pageToken($owner);

        $cases = [
            'plain text' => 'tajna.stranka.x',
            'broken' => substr($valid, 0, -6).'xxxxxx',
            'other encrypted data' => Crypt::encryptString('nieco'),
            'forged json' => Crypt::encryptString(json_encode(['route' => 'admin', 'action' => 'X@y'])),
            'token of another user' => $valid,
            'missing' => null,
        ];

        foreach ($cases as $label => $token) {
            Http::fake(['*' => Http::response([], 201)]);
            $user = $label === 'token of another user' ? $this->user(2, 'iny@firma.sk') : $owner;
            $this->submit($user, $token === null ? [] : ['page_ctx' => $token])->assertCreated();

            $context = $this->sentContext();
            foreach (['route', 'action', 'method'] as $key) {
                $this->assertArrayNotHasKey($key, $context, $label);
            }
            $this->assertArrayHasKey('php_version', $context, $label);
        }
    }

    public function test_page_without_route_and_package_page_get_no_token_and_closure_route_only_route(): void
    {
        $user = $this->user();

        $this->assertNull($this->pageToken($user, '/mixality-reporter/x'));

        // A closure route has a name but no controller: only the route goes into the token.
        $this->submit($user, ['page_ctx' => $this->pageToken($user, '/closure')])->assertCreated();
        $context = $this->sentContext();
        $this->assertSame('closure.page', $context['route']);
        $this->assertArrayNotHasKey('action', $context);

        $this->actingAs($user);
        $html = \Illuminate\Support\Facades\Blade::render('<x-mixality-reporter::button />');
        $this->assertStringContainsString('data-mxr-root', $html);
        $this->assertStringNotContainsString('data-page-ctx', $html);

        Http::fake(['*' => Http::response([], 201)]);
        $this->submit($user)->assertCreated();
        $this->assertArrayNotHasKey('route', $this->sentContext());
    }

    public function test_user_role_comes_from_the_invokable_class(): void
    {
        config(['mixality-reporter.role' => ReporterRole::class]);
        $this->submit($this->user())->assertCreated();
        $this->assertSame('majiteľ', $this->sentContext()['user_role']);
    }

    public function test_user_role_is_left_out_without_config_null_or_exception(): void
    {
        foreach ([null, NullRole::class, ThrowingRole::class, 'Neexistuje\\Trieda', fn () => 'closure'] as $role) {
            Http::fake(['*' => Http::response([], 201)]);
            config(['mixality-reporter.role' => $role]);
            $this->submit($this->user())->assertCreated();
            $this->assertArrayNotHasKey('user_role', $this->sentContext());
        }
    }

    public function test_server_errors_contain_only_class_file_line_and_time_of_the_user(): void
    {
        $this->app->setBasePath(dirname(__DIR__, 2));
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0, 'UTC'));
        $a = $this->user(1);
        $b = $this->user(2, 'b@firma.sk');

        $this->actingAs($a)->get('/boom')->assertStatus(500);
        $this->actingAs($a);
        app(ExceptionHandler::class)->report(new RuntimeException('tajna sprava'));
        $this->actingAs($b);
        app(ExceptionHandler::class)->report(new \LogicException('sprava B'));

        $this->submit($a)->assertCreated();
        $errors = $this->sentContext()['server_errors'];
        $this->assertCount(2, $errors);
        foreach ($errors as $error) {
            $this->assertSame(['class', 'file', 'line', 'at'], array_keys($error));
            $this->assertSame(RuntimeException::class, $error['class']);
        }
        $this->assertSame('tests/Fixtures/PageController.php', $errors[0]['file']);
        $this->assertStringNotContainsString('tajna sprava', $this->rawBody());
        $this->assertStringNotContainsString('sprava B', $this->rawBody());

        Http::fake(['*' => Http::response([], 201)]);
        $this->submit($b)->assertCreated();
        $errors = $this->sentContext()['server_errors'];
        $this->assertCount(1, $errors);
        $this->assertSame(\LogicException::class, $errors[0]['class']);

        Http::fake(['*' => Http::response([], 201)]);
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 16, 0, 'UTC'));
        $this->submit($a)->assertCreated();
        $this->assertArrayNotHasKey('server_errors', $this->sentContext());
    }

    public function test_only_five_newest_errors_and_no_guest_errors_and_no_dont_report(): void
    {
        $user = $this->user();

        app(ExceptionHandler::class)->report(new RuntimeException('host'));
        $this->actingAs($user);
        foreach (range(1, 7) as $i) {
            app(ExceptionHandler::class)->report(new RuntimeException('e'.$i));
        }
        app(ExceptionHandler::class)->report(ValidationException::withMessages(['a' => 'b']));

        $this->submit($user)->assertCreated();
        $errors = $this->sentContext()['server_errors'];

        $this->assertCount(5, $errors);
        $this->assertSame(array_fill(0, 5, RuntimeException::class), array_column($errors, 'class'));
    }

    public function test_file_outside_of_base_path_is_reduced_to_its_name(): void
    {
        $this->actingAs($this->user());
        app(ExceptionHandler::class)->report(new RuntimeException('x'));

        $this->submit($this->user())->assertCreated();
        $file = $this->sentContext()['server_errors'][0]['file'];

        $this->assertSame('ContextTest.php', $file);
    }

    public function test_app_version_from_config(): void
    {
        config(['mixality-reporter.app_version' => 'v2.4.1']);
        $this->submit($this->user())->assertCreated();
        $this->assertSame('v2.4.1', $this->sentContext()['app_version']);
    }

    public function test_app_version_from_git_head_with_ref_packed_ref_and_detached_head(): void
    {
        $hash = 'abcdef0123456789abcdef0123456789abcdef01';
        $dir = sys_get_temp_dir().'/mxr-git-'.uniqid();
        File::ensureDirectoryExists($dir.'/.git/refs/heads');
        $this->app->setBasePath($dir);

        try {
            $cases = [
                'ref' => function () use ($dir, $hash) {
                    file_put_contents($dir.'/.git/HEAD', "ref: refs/heads/main\n");
                    file_put_contents($dir.'/.git/refs/heads/main', $hash."\n");
                },
                'packed' => function () use ($dir, $hash) {
                    unlink($dir.'/.git/refs/heads/main');
                    file_put_contents($dir.'/.git/packed-refs', "# pack-refs\n$hash refs/heads/main\n");
                },
                'detached' => function () use ($dir, $hash) {
                    file_put_contents($dir.'/.git/HEAD', $hash."\n");
                },
            ];
            foreach ($cases as $label => $prepare) {
                $prepare();
                Http::fake(['*' => Http::response([], 201)]);
                $this->submit($this->user())->assertCreated();
                $this->assertSame('abcdef0', $this->sentContext()['app_version'], $label);
            }

            File::deleteDirectory($dir.'/.git');
            Http::fake(['*' => Http::response([], 201)]);
            $this->submit($this->user())->assertCreated();
            $this->assertArrayNotHasKey('app_version', $this->sentContext());
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_browser_context_is_passed_on_and_cannot_overwrite_server_keys(): void
    {
        config(['mixality-reporter.role' => ReporterRole::class]);
        $client = [
            'browser' => 'Mozilla/5.0 Test',
            'viewport' => '1280x720',
            'device' => 'desktop',
            'locale' => 'sk-SK',
            'timezone' => 'Europe/Bratislava',
            'client_time' => '2026-12-05T10:00:00.000Z',
            'js_errors' => [['message' => 'x is not defined', 'source' => 'https://web.sk/app.js?token=TAJNE', 'line' => 12, 'at' => '2026-12-05T10:00:00.000Z']],
            'route' => 'podvrh',
            'laravel_version' => '1.0',
            'php_version' => '1.0',
            'user_role' => 'admin',
            'server_errors' => [['class' => 'Podvrh']],
            'cookies' => 'TAJNE',
            'unknown' => 'x',
        ];

        $this->submit($this->user(), ['client_ctx' => json_encode($client)])->assertCreated();
        $context = $this->sentContext();

        $this->assertSame('Mozilla/5.0 Test', $context['browser']);
        $this->assertSame('1280x720', $context['viewport']);
        $this->assertSame('desktop', $context['device']);
        $this->assertSame('sk-SK', $context['locale']);
        $this->assertSame('Europe/Bratislava', $context['timezone']);
        $this->assertSame([['message' => 'x is not defined', 'source' => 'https://web.sk/app.js', 'line' => 12, 'at' => '2026-12-05T10:00:00.000Z']], $context['js_errors']);
        $this->assertSame('majiteľ', $context['user_role']);
        $this->assertSame(app()->version(), $context['laravel_version']);
        $this->assertSame(PHP_VERSION, $context['php_version']);
        $this->assertArrayNotHasKey('route', $context);
        $this->assertArrayNotHasKey('server_errors', $context);
        $this->assertArrayNotHasKey('cookies', $context);
        $this->assertArrayNotHasKey('unknown', $context);
        $this->assertStringNotContainsString('TAJNE', $this->rawBody());
    }

    public function test_invalid_browser_values_are_dropped(): void
    {
        foreach ([
            ['{not json', []],
            [json_encode(['device' => 'tv', 'viewport' => 'abc', 'locale' => ['x']]), []],
            [str_repeat('a', 40000), []],
        ] as [$raw]) {
            Http::fake(['*' => Http::response([], 201)]);
            $this->submit($this->user(), ['client_ctx' => $raw])->assertCreated();
            $context = $this->sentContext();
            foreach (['device', 'viewport', 'locale', 'browser', 'js_errors'] as $key) {
                $this->assertArrayNotHasKey($key, $context);
            }
        }
    }

    public function test_only_five_js_errors_with_cut_messages(): void
    {
        $errors = array_map(fn ($i) => ['message' => str_repeat('š', 500).$i, 'source' => 'https://web.sk/a.js#x', 'line' => $i, 'at' => 'now'], range(1, 20));
        $this->submit($this->user(), ['client_ctx' => json_encode(['js_errors' => $errors], JSON_UNESCAPED_UNICODE)])->assertCreated();
        $js = $this->sentContext()['js_errors'];

        $this->assertCount(5, $js);
        $this->assertSame(300, mb_strlen($js[0]['message']));
        $this->assertSame(20, $js[4]['line']);
        $this->assertSame('https://web.sk/a.js', $js[0]['source']);
    }

    public function test_context_is_trimmed_below_16_kb(): void
    {
        $this->app->setBasePath(dirname(__DIR__, 2));
        $this->actingAs($this->user());
        foreach (range(1, 5) as $i) {
            app(ExceptionHandler::class)->report(new RuntimeException('x'));
        }
        $errors = array_map(fn ($i) => ['message' => str_repeat('š', 300), 'source' => str_repeat('a', 300), 'line' => $i, 'at' => str_repeat('1', 40)], range(1, 5));
        $client = ['browser' => str_repeat('Ž', 300), 'timezone' => str_repeat('t', 64), 'locale' => str_repeat('l', 35), 'js_errors' => $errors];

        $this->submit($this->user(), ['client_ctx' => json_encode($client)])->assertCreated();
        $context = $this->sentContext();

        $this->assertLessThan(16384, strlen(json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        $this->assertArrayHasKey('php_version', $context);
    }

    public function test_nothing_private_gets_into_the_payload_or_the_log(): void
    {
        config(['mixality-reporter.role' => ReporterRole::class]);
        $this->actingAs($this->user());
        app(ExceptionHandler::class)->report(new RuntimeException('TAJNE5'));

        $this->withUnencryptedCookie('moje_cookie', 'TAJNE1')
            ->withSession(['k' => 'TAJNE2'])
            ->withHeaders(['Authorization' => 'TAJNE4', 'X-Secret' => 'TAJNE6'])
            ->actingAs($this->user())
            ->postJson('/mixality-reporter', $this->form(['password' => 'TAJNE3', 'client_ctx' => json_encode(['browser' => 'UA'])]))
            ->assertCreated();

        $body = $this->rawBody();
        $this->assertNotNull($this->sentContext());
        $log = is_file($this->log) ? (string) file_get_contents($this->log) : '';
        $forbidden = ['TAJNE1', 'TAJNE2', 'TAJNE3', 'TAJNE4', 'TAJNE5', 'TAJNE6', self::SECRET, base64_encode(str_repeat('k', 32))];
        foreach ($forbidden as $value) {
            $this->assertStringNotContainsString($value, $body);
            // The site's own log may hold the exception message by itself; the package writes none (checked on the rest).
            if ($value !== 'TAJNE5') {
                $this->assertStringNotContainsString($value, $log);
            }
        }
    }

    public function test_screenshot_passes_the_limits(): void
    {
        $png = "\x89PNG\r\n\x1a\n".str_repeat("\0", 9 * 1024 * 1024);
        $this->submit($this->user(), ['files' => [UploadedFile::fake()->createWithContent('snimka-obrazovky.png', $png)]])->assertCreated();

        Http::assertSent(function (Request $request) use ($png) {
            $parts = [];
            foreach ($request->data() as $part) {
                $parts[$part['name']][] = $part;
            }
            $payload = json_decode($parts['payload'][0]['contents'], true);

            return $payload['files'][0]['name'] === 'snimka-obrazovky.png'
                && $payload['files'][0]['sha256'] === hash('sha256', $png)
                && $parts['files[]'][0]['filename'] === 'snimka-obrazovky.png';
        });
    }

    public function test_jpeg_screenshot_passes_and_png_above_10_mb_is_rejected(): void
    {
        $this->submit($this->user(), ['files' => [UploadedFile::fake()->createWithContent('snimka-obrazovky.jpg', "\xFF\xD8\xFF\xE0".str_repeat("\0", 2048))]])->assertCreated();

        $big = "\x89PNG\r\n\x1a\n".str_repeat("\0", 10 * 1024 * 1024 + 10);
        Http::fake();
        $this->submit($this->user(), ['files' => [UploadedFile::fake()->createWithContent('snimka-obrazovky.png', $big)]])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['files']]);
        Http::assertNothingSent();
    }

    public function test_four_files_and_a_screenshot_pass_but_five_and_a_screenshot_do_not(): void
    {
        $file = fn ($name) => UploadedFile::fake()->createWithContent($name, 'obsah '.$name);

        $four = array_map($file, ['a.txt', 'b.txt', 'c.txt', 'd.txt', 'snimka-obrazovky.png']);
        $this->submit($this->user(), ['files' => $four])->assertCreated();

        Http::fake();
        $six = array_map($file, ['a.txt', 'b.txt', 'c.txt', 'd.txt', 'e.txt', 'snimka-obrazovky.png']);
        $this->submit($this->user(), ['files' => $six])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_signature_matches_the_payload_with_context(): void
    {
        $this->submit($this->user(), ['client_ctx' => json_encode(['browser' => 'UA'])])->assertCreated();

        Http::assertSent(function (Request $request) {
            $payload = '';
            foreach ($request->data() as $part) {
                if ($part['name'] === 'payload') {
                    $payload = $part['contents'];
                }
            }
            $expected = (new \Mixality\Reporter\Support\Signer(self::SECRET))->sign(
                'POST', '/api/v1/site/requests', $request->header('X-Mixality-Timestamp')[0], $request->header('X-Mixality-Nonce')[0], $payload
            );

            return str_contains($payload, '"context":{') && $request->header('X-Mixality-Signature') === [$expected];
        });
    }

    public function test_app_rejecting_the_context_gives_a_plain_message(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['message' => 'The context is invalid TAJNE', 'errors' => ['context' => ['TAJNE text appky']]], 422)]);

        $response = $this->submit($this->user())->assertStatus(422);

        $this->assertStringNotContainsString('TAJNE', $response->getContent());
    }

    public function test_rendered_component_has_screenshot_and_collector_but_no_secret(): void
    {
        $html = $this->actingAs($this->user())->get('/stranka')->assertOk()->getContent();

        foreach (['getDisplayMedia', 'data-mxr-shot', 'client_ctx', 'unhandledrejection', 'snimka-obrazovky'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString(self::SECRET, $html);
        $this->assertStringNotContainsString('MIXALITY_REPORTER_SECRET', $html);
        // the only use of storage is the remembered position of the floating button
        $this->assertSame(1, substr_count($html, 'localStorage.getItem'));
        $this->assertSame(1, substr_count($html, 'localStorage.setItem'));
        $this->assertStringContainsString("var KEY = 'mxr-tab';", $html);
        $this->assertStringNotContainsString('document.cookie', $html);
    }
}
