<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Mixality\Reporter\Support\ErrorReporter;
use Mixality\Reporter\Tests\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Automatické hlásenie chýb webu do appky (návrh 2026-12-09, kap. 6.6). */
class ErrorReporterTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('mixality-reporter.errors', true);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow('2026-12-13 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** The same place in the code = the same fingerprint. */
    private function boom(string $message = 'Platba zlyhala'): RuntimeException
    {
        return new RuntimeException($message);
    }

    private function sent(): \Illuminate\Support\Collection
    {
        return Http::recorded(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/api/v1/site/errors'))
            ->map(fn (array $pair) => json_decode(collect($pair[0]->data())->firstWhere('name', 'payload')['contents'], true));
    }

    private function capture(\Throwable $e): void
    {
        report($e);
        $this->app->terminate();
    }

    public function test_error_is_sent_once_per_ten_minutes_with_count(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 202)]);
        $errors = [];
        for ($i = 0; $i < 3; $i++) {
            $errors[] = $this->boom();
        }
        // three exceptions from the same line
        foreach ($errors as $e) {
            $this->capture($e);
        }
        $this->assertCount(1, $this->sent());
        $first = $this->sent()->first();
        $this->assertSame(RuntimeException::class, $first['class']);
        $this->assertSame(1, $first['count']);
        $this->assertStringEndsWith('tests/Feature/ErrorReporterTest.php', $first['file']);
        $this->assertStringStartsNotWith('/', $first['file']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $first['fingerprint']);

        Carbon::setTestNow('2026-12-13 12:11:00');
        $this->capture($errors[0]);

        $this->assertCount(2, $this->sent());
        $this->assertSame(4, $this->sent()->last()['count']);
    }

    public function test_validation_and_404_are_ignored(): void
    {
        Http::fake();

        $this->capture(ValidationException::withMessages(['a' => 'b']));
        $this->capture(new NotFoundHttpException);
        $this->capture(new AuthenticationException);

        $this->assertCount(0, $this->sent());
    }

    public function test_app_failure_never_breaks_the_page(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        app(ErrorReporter::class)->capture($this->boom());
        $this->app->terminate();

        Http::fake(['*' => Http::response('nie', 500)]);
        app(ErrorReporter::class)->capture($this->boom('iná'));
        $this->app->terminate();

        $this->assertTrue(true); // no exception escaped
    }

    public function test_errors_can_be_disabled(): void
    {
        config(['mixality-reporter.errors' => false]);
        Http::fake();

        $this->capture($this->boom());

        $this->assertCount(0, $this->sent());
    }

    public function test_message_has_long_numbers_masked(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 202)]);

        $this->capture($this->boom('Karta 4111111111111111 objednávka 123456 zlyhala'));

        $this->assertSame('Karta … objednávka 123456 zlyhala', $this->sent()->first()['message']);
    }

    public function test_database_error_sends_no_sql_or_bindings(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 202)]);

        $this->capture(new \Illuminate\Database\QueryException('mysql', 'insert into contacts (email) values (?)', ['jana@web.test'], new \Exception('Duplicate entry')));

        $message = $this->sent()->first()['message'];
        $this->assertStringNotContainsString('jana@web.test', $message);
        $this->assertStringNotContainsString('insert', $message);
    }
}
