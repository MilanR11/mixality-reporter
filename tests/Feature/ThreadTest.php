<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Mixality\Reporter\Support\Signer;
use Mixality\Reporter\Tests\TestCase;

/** Detail požiadavky, akcie, obrázky a brána „vidí všetko“ (balíček 0.4, návrh 2026-12-09 kap. 6.1–6.4). */
class ThreadTest extends TestCase
{
    private const REF = '0123456789abcdef0123456789abcdef';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('mixality-reporter.my_reports', true);
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->allowReporting();
    }

    private function detailJson(array $cards): array
    {
        return ['request' => [
            'ref' => self::REF, 'title' => 'Formulár', 'status' => 'in_progress', 'status_label' => 'Robí sa',
            'created_at' => '2026-12-13T12:00:00+00:00', 'updated_at' => '2026-12-13T12:00:00+00:00',
            'history' => [], 'replies' => [], 'rejection_reason' => null, 'step' => 'testing',
            'timeline' => [['key' => 'received', 'label' => 'Prijatá', 'icon' => 'received', 'at' => null, 'done' => true, 'current' => false, 'extra' => 'x']],
            'reporter_name' => 'Jana', 'needs_action' => false, 'cards_count' => count($cards), 'cards' => $cards,
        ]];
    }

    private function messageCard(): array
    {
        return ['id' => 'm1', 'type' => 'message', 'at' => '2026-12-13T12:00:00+00:00', 'author' => 'mixality', 'state' => 'closed',
            'text' => 'Ahoj', 'images' => [['id' => '7', 'name' => 'a.png']], 'fallback_text' => 'Ahoj', 'internal_note' => 'TAJNE'];
    }

    public function test_scope_all_only_with_gate_all(): void
    {
        Http::fake(['*' => Http::response(['requests' => []], 200)]);
        $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/data')->assertOk();
        Http::assertSent(fn (Request $r) => ! str_contains($r->url(), 'scope='));

        Cache::flush();
        Gate::define('mixality-report-all', fn ($user = null) => true);
        $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/data')->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'scope=all'));
    }

    public function test_scope_param_from_browser_is_ignored(): void
    {
        Http::fake(['*' => Http::response($this->detailJson([]), 200)]);

        $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/'.self::REF.'?scope=all')->assertOk();

        Http::assertSent(fn (Request $r) => ! str_contains($r->url(), 'scope=all'));
    }

    public function test_detail_passes_cards_and_drops_unknown_fields(): void
    {
        $unknown = ['id' => 'x1', 'type' => 'poll', 'at' => null, 'author' => 'mixality', 'state' => 'open', 'fallback_text' => 'Anketa', 'secret' => 'TAJNE'];
        Http::fake(['*' => Http::response($this->detailJson([$this->messageCard(), $unknown]), 200)]);

        $json = $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/'.self::REF)->assertOk()->json();

        $this->assertTrue($json['ok']);
        $this->assertSame('testing', $json['request']['step']);
        $this->assertSame('Ahoj', $json['request']['cards'][0]['text']);
        $this->assertSame([['id' => '7', 'name' => 'a.png']], $json['request']['cards'][0]['images']);
        $this->assertSame('poll', $json['request']['cards'][1]['type']);
        $this->assertSame('Anketa', $json['request']['cards'][1]['fallback_text']);
        $this->assertStringNotContainsString('TAJNE', json_encode($json));
        $this->assertArrayNotHasKey('extra', $json['request']['timeline'][0]);
    }

    public function test_detail_with_invalid_ref_is_404_without_calling_app(): void
    {
        Http::fake();

        $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/../../x')->assertNotFound();
        $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/NOTAREF')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_action_sends_signed_payload_with_actor_from_auth(): void
    {
        Http::fake(['*' => Http::response($this->detailJson([$this->messageCard()]), 200)]);
        $user = $this->reporterUser('jana@firma.sk', 'Jana Nováková');

        $this->actingAs($user)->post('/mixality-reporter/akcia/'.self::REF, [
            'type' => 'message', 'text' => 'Áno', 'actor' => ['email' => 'hacker@zly.sk'], 'scope' => 'all',
            'files' => [UploadedFile::fake()->image('s.png', 5, 5)],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('request.cards.0.text', 'Ahoj');

        Http::assertSent(function (Request $r) {
            if ($r->method() !== 'POST') {
                return false;
            }
            $payload = collect($r->data())->firstWhere('name', 'payload')['contents'];
            $data = json_decode($payload, true);
            $path = parse_url($r->url(), PHP_URL_PATH);
            $expected = (new Signer(self::SECRET))->sign('POST', $path, $r->header('X-Mixality-Timestamp')[0], $r->header('X-Mixality-Nonce')[0], $payload);

            return $path === '/api/v1/site/requests/'.self::REF.'/actions'
                && $data['type'] === 'message'
                && $data['data'] === ['text' => 'Áno']
                && $data['actor'] === ['name' => 'Jana Nováková', 'email' => 'jana@firma.sk']
                && $data['scope'] === 'own'  // payload always names the scope
                && count($data['files']) === 1
                && hash_equals($expected, $r->header('X-Mixality-Signature')[0]);
        });
    }

    public function test_action_failure_returns_json_error_not_500(): void
    {
        $user = $this->reporterUser();
        foreach ([
            fn () => Http::response('chyba', 500),
            fn () => throw new ConnectionException('timeout'),
            fn () => Http::response('<html>nie json', 200),
            fn () => Http::response(['error' => 'closed'], 409),
        ] as $i => $reply) {
            Http::fake(['*' => $reply]);
            $response = $this->actingAs($user)->postJson('/mixality-reporter/akcia/'.self::REF, ['type' => 'message', 'text' => 'Text '.$i]);

            $this->assertContains($response->status(), [409, 422, 502, 503], 'prípad '.$i);
            $response->assertJsonPath('ok', false);
            $this->assertIsString($response->json('message'));
        }
    }

    public function test_action_clears_cached_list(): void
    {
        $user = $this->reporterUser();
        Http::fake(['*/actions' => Http::response($this->detailJson([]), 200), '*' => Http::response(['requests' => []], 200)]);
        $this->actingAs($user)->getJson('/mixality-reporter/moje/data')->assertOk();
        $this->actingAs($user)->getJson('/mixality-reporter/moje/data')->assertOk();
        $this->assertSame(1, Http::recorded(fn (Request $r) => $r->method() === 'GET')->count());

        $this->actingAs($user)->postJson('/mixality-reporter/akcia/'.self::REF, ['type' => 'message', 'text' => 'Áno'])->assertOk();
        $this->actingAs($user)->getJson('/mixality-reporter/moje/data')->assertOk();

        $this->assertSame(2, Http::recorded(fn (Request $r) => $r->method() === 'GET')->count());
    }

    public function test_image_proxy_sets_sandbox_headers_and_rejects_non_image_type(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        Http::fake(['*' => Http::response($png, 200, ['Content-Type' => 'image/png'])]);

        $response = $this->actingAs($this->reporterUser())->get('/mixality-reporter/obrazok/'.self::REF.'/7')->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('sandbox', $response->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/requests/'.self::REF.'/images/7?email='));
    }

    public function test_image_proxy_rejects_svg_sent_as_png(): void
    {
        Http::fake(['*' => Http::response('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>', 200, ['Content-Type' => 'image/png'])]);

        $this->actingAs($this->reporterUser())->get('/mixality-reporter/obrazok/'.self::REF.'/7')->assertNotFound();
    }

    public function test_opening_detail_clears_cached_list(): void
    {
        $user = $this->reporterUser();
        Http::fake(['*/requests/'.self::REF.'*' => Http::response($this->detailJson([]), 200), '*' => Http::response(['requests' => []], 200)]);
        $this->actingAs($user)->getJson('/mixality-reporter/moje/data')->assertOk();
        $this->actingAs($user)->getJson('/mixality-reporter/moje/'.self::REF)->assertOk();
        $this->actingAs($user)->getJson('/mixality-reporter/moje/data')->assertOk();

        $lists = Http::recorded(fn (Request $r) => $r->method() === 'GET' && ! str_contains($r->url(), self::REF))->count();
        $this->assertSame(2, $lists);
    }

    public function test_list_cache_lives_one_minute(): void
    {
        $this->assertSame(60, \Mixality\Reporter\Support\MyReports::TTL);
    }

    public function test_original_section_and_archived_pass_through(): void
    {
        $card = $this->messageCard() + ['section' => 'original'];
        $json = $this->detailJson([$card]);
        $json['request']['archived'] = true;
        Http::fake(['*' => Http::response($json, 200)]);

        $out = $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/'.self::REF)->assertOk()->json('request');

        $this->assertSame('original', $out['cards'][0]['section']);
        $this->assertTrue($out['archived']);
    }

    public function test_unknown_section_is_dropped(): void
    {
        Http::fake(['*' => Http::response($this->detailJson([$this->messageCard() + ['section' => '<b>x']]), 200)]);

        $out = $this->actingAs($this->reporterUser())->getJson('/mixality-reporter/moje/'.self::REF)->assertOk()->json('request');

        $this->assertArrayNotHasKey('section', $out['cards'][0]);
    }
}
