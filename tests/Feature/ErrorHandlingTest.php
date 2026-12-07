<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Mixality\Reporter\Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    private const FORM = ['kind' => 'bug', 'title' => 'Názov', 'text' => 'Popis', 'page_url' => 'https://web.sk/'];

    /** @var list<array> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->allowReporting();
        Event::listen(MessageLogged::class, function (MessageLogged $e) {
            $this->logged[] = ['level' => $e->level, 'message' => $e->message, 'context' => $e->context];
        });
    }

    private function send(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', self::FORM);
    }

    private function assertNoSecretAnywhere(\Illuminate\Testing\TestResponse $response): void
    {
        $everything = $response->getContent().json_encode($this->logged).serialize(array_map('strval', array_map('json_encode', $this->logged)));
        $this->assertStringNotContainsString(self::SECRET, $everything);
        $this->assertStringNotContainsString('jana@firma.sk', json_encode($this->logged));
    }

    public function test_unavailable_app_gives_slovak_message_and_no_500(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28 secret='.self::SECRET));

        $response = $this->send();

        $response->assertStatus(503)->assertJson(['ok' => false, 'message' => 'Odpoveď neprišla včas. Hlásenie už možno máme; ak ho pošlete znova, nezapíše sa dvakrát.']);
        $this->assertNoSecretAnywhere($response);
        $this->assertNotEmpty($this->logged);
        $this->assertSame('ConnectionException', $this->logged[0]['context']['exception']);
    }

    public function test_duplicate_is_reported_as_already_received(): void
    {
        Http::fake(fn () => Http::response(['duplicate' => true, 'request' => ['title' => 'Názov']], 200));

        $this->send()->assertOk()->assertJson(['ok' => true, 'message' => 'Toto hlásenie sme už prijali.']);
    }

    public function test_unexpected_exception_is_swallowed_and_not_logged_with_its_message(): void
    {
        Http::fake(fn () => throw new \RuntimeException('boom '.self::SECRET));

        $response = $this->send();

        $response->assertStatus(503)->assertJson(['message' => 'Hlásenie sa nepodarilo odoslať, skúste neskôr']);
        $this->assertNoSecretAnywhere($response);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('serverStatuses')]
    public function test_server_errors_give_unavailable_message(int $status): void
    {
        Http::fake(['*' => Http::response('<html>'.self::SECRET.'</html>', $status)]);

        $response = $this->send();

        $response->assertStatus(503)->assertJson(['message' => 'Hlásenie sa nepodarilo odoslať, skúste neskôr']);
        $this->assertNoSecretAnywhere($response);
    }

    public static function serverStatuses(): array
    {
        return [[500], [502], [503], [413], [404]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unauthorizedCodes')]
    public function test_401_gives_misconfigured_message_and_logs_only_the_code(string $code): void
    {
        Http::fake(['*' => Http::response(['message' => 'Zlý podpis '.self::SECRET, 'error' => $code], 401)]);

        $response = $this->send();

        $response->assertStatus(502)->assertJson(['ok' => false, 'message' => 'Prepojenie webu s hláseniami nie je správne nastavené, kontaktujte správcu.']);
        $this->assertStringNotContainsString('Zlý podpis', $response->getContent());
        $this->assertNoSecretAnywhere($response);
        $this->assertSame($code, $this->logged[0]['context']['error']);
    }

    public static function unauthorizedCodes(): array
    {
        return array_map(fn ($c) => [$c], ['missing_headers', 'invalid_key', 'stale_timestamp', 'invalid_signature', 'replayed_nonce']);
    }

    public function test_422_from_the_app_names_fields_in_slovak(): void
    {
        Http::fake(['*' => Http::response(['message' => 'The title field is required.', 'errors' => ['title' => ['The title field is required.'], 'reporter.email' => ['invalid'], 'files.0' => ['bad']]], 422)]);

        $response = $this->send();

        $response->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertStringContainsString('Názov', $response->json('errors.title.0'));
        $this->assertStringContainsString('E-mail v účte', $response->json()['errors']['reporter.email'][0]);
        $this->assertStringContainsString('Príloha', $response->json()['errors']['files.0'][0]);
        $this->assertStringNotContainsString('The title', $response->getContent());
    }

    public function test_429_rate_limit(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Too many', 'error' => 'rate_limited'], 429, ['Retry-After' => '3600'])]);

        $this->send()->assertStatus(429)
            ->assertJson(['message' => 'Za poslednú hodinu bolo odoslaných priveľa hlásení, skúste neskôr.']);
    }

    public function test_429_storage_limit_has_its_own_message(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x', 'error' => 'site_storage_limit'], 429)]);

        $this->send()->assertStatus(429)
            ->assertJson(['message' => 'Prílohy sa teraz nedajú odoslať, pošlite hlásenie bez príloh alebo skúste neskôr.']);
    }

    public function test_messages_stay_slovak_when_the_site_locale_is_english(): void
    {
        config(['app.locale' => 'en']);
        Http::fake(fn () => throw new ConnectionException('x'));

        $this->send()->assertJson(['message' => 'Odpoveď neprišla včas. Hlásenie už možno máme; ak ho pošlete znova, nezapíše sa dvakrát.']);
    }

    public function test_missing_configuration_gives_message_without_calling_the_app(): void
    {
        config(['mixality-reporter.secret' => null]);
        Http::fake();

        $this->send()->assertStatus(503)->assertJson(['message' => 'Hlásenia nie sú nastavené, kontaktujte správcu.']);

        Http::assertNothingSent();
    }

    public function test_timeouts_are_at_most_ten_seconds(): void
    {
        config(['mixality-reporter.timeout' => 120]);
        $seen = [];
        Http::fake(function ($request, $options) use (&$seen) {
            $seen = $options;

            return Http::response([], 201);
        });

        $this->send()->assertCreated();

        $this->assertSame(10, $seen['timeout']);
        $this->assertSame(10, $seen['connect_timeout']);
    }
}
