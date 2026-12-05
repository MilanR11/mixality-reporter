<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Mixality\Reporter\Tests\TestCase;

class MyReportsTest extends TestCase
{
    private const DATA = '/mixality-reporter/moje/data';

    private const SEEN = '/mixality-reporter/moje/seen';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('mixality-reporter.my_reports', true);
        $app['config']->set('app.timezone', 'Europe/Bratislava');
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::createFromTimestampUTC(1790000000));
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $ref, string $updated, array $extra = []): array
    {
        return $extra + [
            'ref' => $ref,
            'title' => 'Hlásenie '.$ref,
            'status' => 'in_progress',
            'status_label' => 'Rieši sa',
            'created_at' => '2026-12-13T12:00:00+00:00',
            'updated_at' => $updated,
            'history' => [
                ['at' => '2026-12-13T12:00:00+00:00', 'status' => 'received', 'status_label' => 'Prijatá'],
                ['at' => '2026-12-14T08:30:00+00:00', 'status' => 'in_progress', 'status_label' => 'Rieši sa'],
            ],
            'replies' => [['at' => '2026-12-14T08:30:00+00:00', 'text' => 'Pozrieme sa na to.']],
            'rejection_reason' => null,
        ];
    }

    /** What the faked app answers now; Http::fake() stubs pile up, so the answer is switched here. */
    private ?\Closure $reply = null;

    private function answer(\Closure $reply): void
    {
        if ($this->reply === null) {
            Http::fake(fn () => ($this->reply)());
        }
        $this->reply = $reply;
    }

    private function fakeList(array $rows): void
    {
        $this->answer(fn () => Http::response(['requests' => $rows], 200));
    }

    private function list()
    {
        return $this->actingAs($this->reporterUser())->getJson(self::DATA);
    }

    private function listCalls(): int
    {
        return Http::recorded(fn (Request $r) => $r->method() === 'GET')->count();
    }

    public function test_data_is_a_signed_get_with_all_fields_and_formatted_dates(): void
    {
        $this->allowReporting();
        Str::createRandomStringsUsing(fn () => 'k3J9xQ2mVb7LtR5wZp0Hs8Yd');
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00', ['status' => 'rejected', 'rejection_reason' => 'Mimo rozsahu zmluvy'])]);

        $this->list()->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stale', false)
            ->assertJsonPath('requests.0.ref', 'H-1')
            ->assertJsonPath('requests.0.created', '13.12.2026 13:00')
            ->assertJsonPath('requests.0.history.1.at', '14.12.2026 09:30')
            ->assertJsonPath('requests.0.history.1.status_label', 'Rieši sa')
            ->assertJsonPath('requests.0.replies.0.text', 'Pozrieme sa na to.')
            ->assertJsonPath('requests.0.rejection_reason', 'Mimo rozsahu zmluvy');

        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === 'https://app.test/api/v1/site/requests?email=jana%40firma.sk'
            && $r->header('X-Mixality-Signature') === ['4e2aa6e75c5214cc5f1ecb7afe31d11c205be49e932ae022b6d8e0fe68ac1f09']);
    }

    public function test_news_count_counts_only_changes_the_user_has_not_seen(): void
    {
        $this->allowReporting();
        $this->fakeList([
            $this->row('H-1', '2026-12-14T08:30:00+00:00'),   // changed after creation, never seen
            $this->row('H-2', '2026-12-13T12:00:20+00:00'),   // only the saving right after creation
            $this->row('H-3', '2026-12-15T10:00:00+00:00'),   // changed too
        ]);

        $json = $this->list()->assertOk()->assertJsonPath('new_count', 2)->json();

        $this->assertSame([true, false, true], array_column($json['requests'], 'is_new'));
    }

    public function test_news_disappear_after_the_list_is_opened_and_come_back_with_a_new_change(): void
    {
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00'), $this->row('H-2', '2026-12-15T10:00:00+00:00')]);
        $this->list()->assertJsonPath('new_count', 2);

        $this->actingAs($this->reporterUser())->postJson(self::SEEN)->assertOk();

        $json = $this->list()->assertJsonPath('new_count', 0)->json();
        $this->assertSame([false, false], array_column($json['requests'], 'is_new'));

        // A later change of one report (after the 15 minute cache) is news again.
        Carbon::setTestNow(Carbon::now()->addMinutes(16));
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00'), $this->row('H-2', '2026-12-16T09:00:00+00:00')]);
        $json = $this->list()->assertJsonPath('new_count', 1)->json();
        $this->assertSame([false, true], array_column($json['requests'], 'is_new'));
    }

    public function test_news_are_kept_per_user(): void
    {
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);

        $this->actingAs($this->reporterUser())->getJson(self::DATA);
        $this->actingAs($this->reporterUser())->postJson(self::SEEN)->assertOk();

        $this->actingAs($this->reporterUser())->getJson(self::DATA)->assertJsonPath('new_count', 0);
        $this->actingAs($this->reporterUser('peter@firma.sk', 'Peter'))->getJson(self::DATA)->assertJsonPath('new_count', 1);
        // Each e-mail has its own copy and its own call.
        $this->assertSame(2, $this->listCalls());
    }

    public function test_answer_is_cached_for_15_minutes_per_user(): void
    {
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);

        $this->list()->assertOk();
        $this->list()->assertOk();
        $this->assertSame(1, $this->listCalls());

        Carbon::setTestNow(Carbon::now()->addMinutes(14));
        $this->list()->assertOk();
        $this->assertSame(1, $this->listCalls());

        Carbon::setTestNow(Carbon::now()->addMinutes(2));
        $this->list()->assertOk();
        $this->assertSame(2, $this->listCalls());
    }

    public function test_a_new_report_makes_the_next_list_fresh(): void
    {
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);
        $this->list()->assertOk();

        $this->answer(fn () => Http::response(['request' => ['title' => 'x']], 201));
        $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', ['kind' => 'bug', 'title' => 'Nové', 'text' => 'Text'])->assertCreated();

        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);
        $this->list()->assertOk();
        $this->assertSame(2, $this->listCalls()); // the first list and the one after the new report
    }

    public function test_429_shows_last_known_copy_and_next_try_is_after_15_minutes(): void
    {
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);
        $this->list()->assertOk();

        Carbon::setTestNow(Carbon::now()->addMinutes(16));
        $this->answer(fn () => Http::response(['error' => 'rate_limited'], 429, ['Retry-After' => '3600']));

        $this->list()->assertOk()
            ->assertJsonPath('stale', true)
            ->assertJsonPath('requests.0.ref', 'H-1')
            ->assertJsonPath('message', 'Aktuálny stav sa teraz nepodarilo načítať, ukazujeme posledný známy.');
        $this->assertSame(2, $this->listCalls()); // the first list + one 429 (4xx is not repeated)

        // Within 15 minutes the app is not called again.
        Carbon::setTestNow(Carbon::now()->addMinutes(14));
        $this->list()->assertOk()->assertJsonPath('stale', true);
        $this->assertSame(2, $this->listCalls());

        // After 15 minutes it tries again; success replaces the copy.
        Carbon::setTestNow(Carbon::now()->addMinutes(2));
        $this->fakeList([$this->row('H-9', '2026-12-17T08:30:00+00:00')]);
        $this->list()->assertOk()->assertJsonPath('stale', false)->assertJsonPath('requests.0.ref', 'H-9');
        $this->assertSame(3, $this->listCalls());
    }

    public function test_429_without_a_copy_gives_a_slovak_message_and_a_pause_of_15_minutes(): void
    {
        $this->allowReporting();
        $this->answer(fn () => Http::response(['error' => 'rate_limited'], 429));

        $this->list()->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Hlásenia sa teraz nepodarilo načítať, skúste to neskôr.');
        $this->list()->assertStatus(503);
        $this->assertSame(1, $this->listCalls());

        Carbon::setTestNow(Carbon::now()->addMinutes(16));
        $this->list()->assertStatus(503);
        $this->assertSame(2, $this->listCalls());
    }

    public function test_app_outage_is_not_a_500_does_not_leak_the_secret_and_pauses(): void
    {
        $this->allowReporting();
        $calls = 0;
        $this->answer(function () use (&$calls) {
            $calls++;

            throw new ConnectionException('down '.self::SECRET);
        });

        $response = $this->list();

        $response->assertStatus(503)->assertJsonPath('message', 'Hlásenia sa teraz nepodarilo načítať, skúste to neskôr.');
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());
        // A GET is repeated once (with a fresh nonce and time), then the app is left alone for 15 minutes.
        $this->assertSame(2, $calls);
        $this->list()->assertStatus(503);
        $this->assertSame(2, $calls);
    }

    public function test_older_app_without_new_fields_lists_without_a_number(): void
    {
        $this->allowReporting();
        $this->fakeList([['title' => 'Staré hlásenie', 'status' => 'received', 'status_label' => 'Prijatá', 'created_at' => '2026-12-13T12:00:00+00:00']]);

        $this->list()->assertOk()
            ->assertJsonPath('new_count', 0)
            ->assertJsonPath('requests.0.title', 'Staré hlásenie')
            ->assertJsonPath('requests.0.status_label', 'Prijatá')
            ->assertJsonPath('requests.0.ref', null)
            ->assertJsonPath('requests.0.is_new', false)
            ->assertJsonPath('requests.0.history', [])
            ->assertJsonPath('requests.0.replies', []);

        $this->actingAs($this->reporterUser())->postJson(self::SEEN)->assertOk();
    }

    public function test_odd_values_from_the_app_do_not_break_the_list(): void
    {
        $this->allowReporting();
        $this->fakeList([['title' => 'X', 'ref' => ['a'], 'updated_at' => 'nie je dátum', 'history' => 'zle', 'replies' => [1, ['text' => ['a']]], 'rejection_reason' => []], 'text', null]);

        $this->list()->assertOk()->assertJsonPath('new_count', 0)->assertJsonCount(1, 'requests');
    }

    public function test_times_are_shown_in_the_configured_time_zone_even_when_the_site_runs_in_utc(): void
    {
        config()->set('app.timezone', 'UTC');
        config()->set('mixality-reporter.timezone', 'Europe/Bratislava');
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00')]);

        $this->list()->assertOk()->assertJsonPath('requests.0.history.1.at', '14.12.2026 09:30');
    }

    public function test_long_history_and_replies_keep_the_newest_thirty(): void
    {
        $this->allowReporting();
        $items = range(1, 35);
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00', [
            'history' => array_map(fn (int $i) => ['at' => '2026-12-14T08:30:00+00:00', 'status' => 'planned', 'status_label' => 'Krok '.$i], $items),
            'replies' => array_map(fn (int $i) => ['at' => '2026-12-14T08:30:00+00:00', 'text' => 'Odpoveď '.$i], $items),
        ])]);

        $this->list()->assertOk()
            ->assertJsonCount(30, 'requests.0.replies')
            ->assertJsonPath('requests.0.replies.0.text', 'Odpoveď 6')
            ->assertJsonPath('requests.0.replies.29.text', 'Odpoveď 35')
            ->assertJsonCount(30, 'requests.0.history')
            ->assertJsonPath('requests.0.history.29.status_label', 'Krok 35');
    }

    public function test_page_is_a_shell_that_does_not_call_the_app_and_loads_the_list_from_the_site(): void
    {
        $this->allowReporting();
        Http::fake();

        $response = $this->actingAs($this->reporterUser())->get('/mixality-reporter/moje');

        $response->assertOk()
            ->assertSee('Moje hlásenia')
            ->assertSee(url(self::DATA), false)
            ->assertSee(url(self::SEEN), false);
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());
        Http::assertNothingSent();
    }

    public function test_button_is_collapsed_with_accessible_name_and_badge_hidden_from_readers(): void
    {
        $this->allowReporting();
        $this->actingAs($this->reporterUser());
        $html = Blade::render('<x-mixality-reporter::button />');
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('aria-label="Nahlásiť chybu alebo zmenu"', $html);
        $this->assertStringContainsString('class="mxr-label-txt"', $html);
        $this->assertStringContainsString('prefers-reduced-motion', $html);
        $this->assertStringContainsString("opener.setAttribute('aria-label', label)", $html);
        $this->assertStringContainsString("e.key === 'Escape'", $html);
        $this->assertStringContainsString('}, 5000);', $html);
        $this->assertMatchesRegularExpression('/data-mxr-badge aria-hidden="true" hidden/', $html);
    }

    public function test_button_does_not_call_the_app_while_rendering_and_has_badge_tab_and_no_secret(): void
    {
        $this->allowReporting();
        Http::fake();
        $this->actingAs($this->reporterUser());

        $html = Blade::render('<x-mixality-reporter::button />');

        Http::assertNothingSent();
        $this->assertStringContainsString('data-mxr-badge', $html);
        $this->assertStringContainsString('data-mxr-tab="mine"', $html);
        $this->assertStringContainsString('data-reports-url="'.url(self::DATA).'"', $html);
        $this->assertStringContainsString('Moje hlásenia', $html);
        $this->assertStringNotContainsString(self::SECRET, $html);
        // No secret and no e-mail of the reporter in the page either.
        $this->assertStringNotContainsString('jana@firma.sk', $html);
    }

    public function test_texts_are_put_in_as_text_never_as_html(): void
    {
        $this->allowReporting();
        $this->actingAs($this->reporterUser());

        $page = $this->get('/mixality-reporter/moje')->getContent();
        $button = Blade::render('<x-mixality-reporter::button />');

        foreach ([$page, $button] as $html) {
            $this->assertStringNotContainsString('innerHTML', $html);
            $this->assertStringNotContainsString('insertAdjacentHTML', $html);
            $this->assertStringNotContainsString('document.write', $html);
        }
        $this->assertStringContainsString('node.textContent = String(text)', $button);

        // The list comes as JSON (never HTML) and with nosniff.
        $this->allowReporting();
        $this->fakeList([$this->row('H-1', '2026-12-14T08:30:00+00:00', ['title' => '<img src=x onerror=alert(1)>'])]);
        $response = $this->list();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('requests.0.title', '<img src=x onerror=alert(1)>');
    }

    public function test_without_gate_everything_is_403_and_the_app_is_not_called(): void
    {
        Http::fake();
        $user = $this->reporterUser();

        $this->actingAs($user)->get('/mixality-reporter/moje')->assertForbidden();
        $this->actingAs($user)->getJson(self::DATA)->assertForbidden();
        $this->actingAs($user)->postJson(self::SEEN)->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_guest_is_not_let_in(): void
    {
        $this->allowReporting();
        Http::fake();

        $this->getJson(self::DATA)->assertUnauthorized();
        $this->postJson(self::SEEN)->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_routes_have_web_auth_and_gate_middleware(): void
    {
        foreach (['mixality-reporter.index', 'mixality-reporter.data', 'mixality-reporter.seen'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

            $this->assertContains('web', $middleware);
            $this->assertContains('auth', $middleware);
            $this->assertContains('can:mixality-report', $middleware);
        }
    }

    public function test_user_without_email_gets_a_message_and_no_call(): void
    {
        $this->allowReporting();
        Http::fake();

        $this->actingAs($this->reporterUser(''))->getJson(self::DATA)->assertForbidden()
            ->assertJsonPath('message', 'Váš účet nemá e-mail, hlásenie sa nedá odoslať.');

        Http::assertNothingSent();
    }
}
