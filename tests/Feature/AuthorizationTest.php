<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Mixality\Reporter\Tests\TestCase;

class AuthorizationTest extends TestCase
{
    private const FORM = ['kind' => 'bug', 'title' => 'T', 'text' => 'Popis'];

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    public function test_without_a_defined_gate_nobody_can_report(): void
    {
        $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', self::FORM)->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_denying_gate_gives_403(): void
    {
        Gate::define('mixality-report', fn () => false);

        $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', self::FORM)->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_guest_is_rejected(): void
    {
        $this->allowReporting();

        $this->postJson('/mixality-reporter', self::FORM)->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_route_has_web_auth_and_gate_middleware(): void
    {
        $middleware = Route::getRoutes()->getByName('mixality-reporter.store')->gatherMiddleware();

        $this->assertContains('web', $middleware);
        $this->assertContains('auth', $middleware);
        $this->assertContains('can:mixality-report', $middleware);
    }

    public function test_my_reports_page_is_off_by_default(): void
    {
        $this->assertFalse(Route::has('mixality-reporter.index'));
        $this->assertFalse(Route::has('mixality-reporter.data'));
        $this->assertFalse(Route::has('mixality-reporter.seen'));
        $this->assertTrue(Route::has('mixality-reporter.store'));
    }

    public function test_component_is_rendered_only_for_a_user_who_passes_the_gate(): void
    {
        $user = $this->reporterUser();
        $tag = '<x-mixality-reporter::button />';

        // No gate defined.
        $this->actingAs($user);
        $this->assertSame('', trim(Blade::render($tag)));

        // Gate denies.
        Gate::define('mixality-report', fn () => false);
        $this->assertSame('', trim(Blade::render($tag)));

        // Gate allows.
        $this->app->make(\Illuminate\Contracts\Auth\Access\Gate::class)->define('mixality-report', fn () => true);
        $html = Blade::render($tag);
        $this->assertStringContainsString('data-mxr-root', $html);
        $this->assertStringContainsString('name="files[]"', $html);
        $this->assertStringContainsString('name="kind"', $html);
        $this->assertStringContainsString('Nahlásiť chybu alebo zmenu', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringNotContainsString(self::SECRET, $html);
        $this->assertStringNotContainsString(self::KEY, $html);
    }

    public function test_component_is_not_rendered_for_a_guest_or_when_not_configured(): void
    {
        $this->allowReporting();
        $tag = '<x-mixality-reporter::button />';

        $this->assertSame('', trim(Blade::render($tag)));

        $this->actingAs($this->reporterUser());
        $this->assertStringContainsString('data-mxr-root', Blade::render($tag));

        config(['mixality-reporter.secret' => '']);
        $this->assertSame('', trim(Blade::render($tag)));
    }
}
