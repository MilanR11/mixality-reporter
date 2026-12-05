<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mixality\Reporter\Tests\TestCase;

class MyReportsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('mixality-reporter.my_reports', true);
        $app['config']->set('app.timezone', 'Europe/Bratislava');
    }

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_lists_reports_of_the_logged_in_user_with_a_signed_get(): void
    {
        $this->allowReporting();
        Carbon::setTestNow(Carbon::createFromTimestampUTC(1790000000));
        Str::createRandomStringsUsing(fn () => 'k3J9xQ2mVb7LtR5wZp0Hs8Yd');
        Http::fake(['*' => Http::response(['requests' => [
            ['title' => '<b>Nefunguje formulár</b>', 'status' => 'received', 'status_label' => 'Prijatá', 'created_at' => '2026-12-13T12:00:00+00:00'],
        ]], 200)]);

        $response = $this->actingAs($this->reporterUser())->get('/mixality-reporter/moje');

        $response->assertOk()
            ->assertSee('Moje hlásenia')
            ->assertSee('&lt;b&gt;Nefunguje formulár&lt;/b&gt;', false)
            ->assertDontSee('<b>Nefunguje', false)
            ->assertSee('Prijatá')
            ->assertSee('13.12.2026 13:00');

        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === 'https://app.test/api/v1/site/requests?email=jana%40firma.sk'
            && $r->header('X-Mixality-Signature') === ['4e2aa6e75c5214cc5f1ecb7afe31d11c205be49e932ae022b6d8e0fe68ac1f09']);
    }

    public function test_without_gate_403(): void
    {
        Http::fake();

        $this->actingAs($this->reporterUser())->get('/mixality-reporter/moje')->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_app_outage_shows_slovak_message_not_500(): void
    {
        $this->allowReporting();
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;

            throw new ConnectionException('down '.self::SECRET);
        });

        $response = $this->actingAs($this->reporterUser())->get('/mixality-reporter/moje');

        $response->assertOk()->assertSee('Hlásenie sa nepodarilo odoslať, skúste neskôr');
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());
        // A GET is repeated once (with a fresh nonce and time).
        $this->assertSame(2, $calls);
    }
}
