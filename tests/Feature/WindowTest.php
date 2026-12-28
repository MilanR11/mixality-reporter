<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Mixality\Reporter\Tests\TestCase;

/** Okno 0.6: úvod, chat s Mixom, novinky, kontakt, zmluva a poradie želaní. */
class WindowTest extends TestCase
{
    private const P = '/mixality-reporter';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('mixality-reporter.timezone', 'Europe/Bratislava');
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-28 09:00:00');
        $this->allowReporting();
        $this->actingAs($this->reporterUser());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function home(array $extra = []): array
    {
        return $extra + [
            'site' => ['ok' => true, 'text' => 'Web funguje', 'secret' => 'X'], 'maintenance' => null,
            'features' => ['chat' => true, 'news' => true, 'contact' => true], 'chat' => ['on' => true, 'left' => 20],
            'questions' => [['id' => 3, 'question' => 'Ako pridám zamestnanca?', 'answer' => 'interné']],
            'news' => [['id' => 7, 'title' => 'Nové tlačidlo', 'text' => 'Potvrdíte jedným klikom.', 'at' => '2026-12-28T06:00:00+00:00', 'image' => true]],
            'contact' => ['phone' => '0900 555 010', 'hours' => 'Po až Pi', 'email' => 'info@mixality.sk', 'agreement' => '2026-11-03T10:00:00+00:00'],
        ];
    }

    public function test_home_is_signed_and_passes_only_known_fields(): void
    {
        Http::fake(['*' => Http::response($this->home())]);

        $response = $this->getJson(self::P.'/okno?email=iny@firma.sk&scope=all')->assertOk()
            ->assertJsonPath('site', ['ok' => true, 'text' => 'Web funguje'])
            ->assertJsonPath('news.0.at', 'Dnes')->assertJsonPath('contact.agreement', '3. 11. 2026')
            ->assertJsonPath('questions.0', ['id' => 3, 'question' => 'Ako pridám zamestnanca?']);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://app.test/api/v1/site/home?email=jana%40firma.sk') && ! str_contains($r->url(), 'scope=all') && $r->hasHeader('X-Mixality-Signature'));
    }

    public function test_older_app_and_outage_keep_the_window_usable(): void
    {
        $reply = fn () => Http::response($this->home());
        Http::fake(function () use (&$reply) { return $reply(); });
        $this->getJson(self::P.'/okno')->assertJsonPath('offline', false);

        // the phone stays at hand when the app does not answer
        $reply = fn () => throw new ConnectionException('tajné '.self::SECRET);
        $response = $this->getJson(self::P.'/okno')->assertOk()->assertJsonPath('offline', true)
            ->assertJsonPath('contact.phone', '0900 555 010')->assertJsonPath('chat', null);
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());

        $reply = fn () => Http::response(['message' => 'Not found'], 404);
        $this->getJson(self::P.'/okno')->assertOk()->assertJsonPath('offline', false)->assertJsonPath('news', []);
        $reply = fn () => Http::response('<html>', 200);
        $this->getJson(self::P.'/okno')->assertOk()->assertJsonPath('offline', true);
    }

    public function test_chat_question_carries_the_person_from_the_server(): void
    {
        Http::fake(['*' => Http::response(['left' => 19, 'messages' => [
            ['id' => 'm1', 'from' => 'me', 'text' => 'Nejde to', 'at' => '2026-12-28T08:41:00+00:00', 'waiting' => true],
            ['id' => 'm2', 'from' => 'mixo', 'text' => 'Pripravil som hlásenie.', 'at' => '2026-12-28T08:42:00+00:00', 'rate' => false, 'helpful' => null, 'hand' => null,
                'draft' => ['kind' => 'bug', 'title' => 'Nejde to', 'text' => 'Po kliknutí nič.'], 'suggestion' => 'interné'],
        ]])]);

        $response = $this->postJson(self::P.'/rozhovor', ['type' => 'ask', 'uid' => 'abcdefgh-1', 'text' => ' Nejde to ', 'page_url' => 'https://web.test/x?token=tajne#y', 'actor' => ['email' => 'iny@firma.sk']])
            ->assertOk()->assertJsonPath('messages.0.at', '09:41')->assertJsonPath('messages.1.draft.sent', false)->assertJsonPath('left', 19);
        $this->assertStringNotContainsString('interné', $response->getContent());

        Http::assertSent(function (Request $r) {
            $payload = json_decode(collect($r->data())->firstWhere('name', 'payload')['contents'], true);

            return $r->url() === 'https://app.test/api/v1/site/chat' && $payload['actor'] === ['name' => 'Jana Nováková', 'email' => 'jana@firma.sk'] && $payload['scope'] === 'own'
                && $payload['data'] === ['uid' => 'abcdefgh-1', 'text' => 'Nejde to', 'page_url' => 'https://web.test/x'];
        });

        // sending the prepared report is remembered, so it is not offered again after a reload
        $this->post(self::P, ['kind' => 'bug', 'text' => 'Po kliknutí nič.', 'title' => 'Nejde to', 'draft' => 'm2'], ['Accept' => 'application/json'])->assertSuccessful();
        $this->getJson(self::P.'/rozhovor')->assertJsonPath('messages.1.draft.sent', true);
    }

    public function test_wrong_input_never_reaches_the_app(): void
    {
        Http::fake();

        $this->postJson(self::P.'/rozhovor', ['type' => 'ask', 'uid' => 'abcdefgh-1', 'text' => '  '])->assertStatus(422)->assertJsonPath('ok', false);
        $this->postJson(self::P.'/rozhovor', ['type' => 'hand', 'id' => '../x'])->assertStatus(422);
        $this->postJson(self::P.'/rozhovor', ['type' => 'delete', 'id' => 'm1'])->assertStatus(422);
        $this->postJson(self::P.'/zavolat', ['phone' => 'zavolajte'])->assertStatus(422);
        $this->postJson(self::P.'/poradie', ['refs' => ['zle']])->assertStatus(422);
        $this->get(self::P.'/subor/x.php')->assertNotFound();
        $this->get(self::P.'/subor/composer.json')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_failures_are_plain_messages(): void
    {
        foreach ([429 => 429, 409 => 409, 422 => 422, 500 => 503, 401 => 503] as $status => $expected) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => Http::response(['message' => 'TAJNE'], $status)]);
            $response = $this->postJson(self::P.'/rozhovor', ['type' => 'rate', 'id' => 'm5', 'helpful' => '0'])->assertStatus($expected)->assertJsonPath('ok', false);
            $this->assertStringNotContainsString('TAJNE', $response->getContent());
            $this->assertNotSame('', $response->json('message'));
        }
    }

    public function test_callback_order_and_urgent_report_are_sent(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 201)]);
        $ref = str_repeat('a', 32);

        $this->postJson(self::P.'/zavolat', ['phone' => '0900 123 456', 'note' => 'faktúry'])->assertOk()->assertJson(['ok' => true]);
        $this->postJson(self::P.'/poradie', ['refs' => [$ref]])->assertOk();
        $this->post(self::P, ['kind' => 'bug', 'text' => 'Nejde web. Vôbec.', 'urgent' => '1'], ['Accept' => 'application/json'])->assertSuccessful();
        $this->post(self::P, ['kind' => 'change', 'text' => 'Chcem graf', 'urgent' => '1'], ['Accept' => 'application/json'])->assertSuccessful();

        $sent = Http::recorded()->map(fn ($pair) => json_decode(collect($pair[0]->data())->firstWhere('name', 'payload')['contents'], true));
        $this->assertSame(['phone' => '0900 123 456', 'note' => 'faktúry'], $sent[0]['data']);
        $this->assertSame([$ref], $sent[1]['refs']);
        $this->assertSame(['Nejde web', true], [$sent[2]['title'], $sent[2]['urgent']]);
        $this->assertArrayNotHasKey('urgent', $sent[3]);
    }

    public function test_agreement_uses_scope_of_the_gate_and_files_are_served(): void
    {
        Gate::define('mixality-report-all', fn () => true);
        Http::fake(['*' => Http::response(['number' => 1, 'approved_at' => '2026-11-03T10:00:00+00:00', 'documents' => [['title' => 'Zmluva', 'text' => 'Text']]])]);

        $this->getJson(self::P.'/zmluva')->assertOk()->assertJsonPath('documents.0.title', 'Zmluva')->assertJsonPath('at', '3. 11. 2026');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'scope=all'));
        foreach (\Mixality\Reporter\Http\Controllers\WindowController::FILES as $file) {
            $this->get(self::P.'/subor/'.$file)->assertOk();
        }
    }

    public function test_news_picture_must_be_an_image(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Http::fake(['*/news/7/image*' => Http::response($png, 200, ['Content-Type' => 'image/png']), '*' => Http::response('<script>', 200, ['Content-Type' => 'text/html'])]);

        $this->get(self::P.'/novinka/7')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(self::P.'/novinka/8')->assertNotFound();
    }

    public function test_everything_needs_the_gate(): void
    {
        Gate::define('mixality-report', fn () => false);
        Http::fake();

        foreach (['okno', 'rozhovor', 'zmluva', 'novinka/7', 'subor/hlava.webp'] as $path) {
            $this->get(self::P.'/'.$path)->assertForbidden();
        }
        foreach (['rozhovor', 'zavolat', 'poradie'] as $path) {
            $this->postJson(self::P.'/'.$path)->assertForbidden();
        }
        Http::assertNothingSent();
    }
}
