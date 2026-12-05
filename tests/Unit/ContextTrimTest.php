<?php

namespace Mixality\Reporter\Tests\Unit;

use Mixality\Reporter\Context\ContextBuilder;
use PHPUnit\Framework\TestCase;

class ContextTrimTest extends TestCase
{
    private function context(): array
    {
        return [
            'route' => 'kontakt',
            'php_version' => '8.3.0',
            'server_errors' => array_fill(0, 5, ['class' => 'RuntimeException', 'file' => 'app/X.php', 'line' => 10, 'at' => '2026-12-05T10:00:00+00:00']),
            'browser' => str_repeat('B', 300),
            'viewport' => '1280x800',
            'js_errors' => array_fill(0, 5, ['message' => str_repeat('m', 300), 'source' => 'https://x.sk/app.js', 'line' => 3, 'at' => '2026-12-05T10:00:00+00:00']),
        ];
    }

    private function jsonSize(array $c): int
    {
        return strlen(json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function test_small_context_is_left_alone(): void
    {
        $this->assertSame($this->context(), (new ContextBuilder)->trim($this->context(), 100000));
    }

    public function test_js_errors_are_shortened_first(): void
    {
        $c = $this->context();
        $max = $this->jsonSize($c) - 100;
        $out = (new ContextBuilder)->trim($c, $max);

        $this->assertLessThanOrEqual($max, $this->jsonSize($out));
        $this->assertLessThan(5, count($out['js_errors'] ?? []));
        $this->assertCount(5, $out['server_errors']);
        $this->assertSame(str_repeat('B', 300), $out['browser']);
    }

    public function test_server_errors_go_after_js_errors_and_browser_after_that(): void
    {
        $c = $this->context();
        $withoutJs = $c;
        unset($withoutJs['js_errors']);
        $out = (new ContextBuilder)->trim($c, $this->jsonSize($withoutJs) - 50);

        $this->assertArrayNotHasKey('js_errors', $out);
        $this->assertLessThan(5, count($out['server_errors'] ?? []));
        $this->assertSame(str_repeat('B', 300), $out['browser']);

        $out = (new ContextBuilder)->trim($c, 120);
        $this->assertArrayNotHasKey('js_errors', $out);
        $this->assertArrayNotHasKey('server_errors', $out);
        $this->assertArrayNotHasKey('browser', $out);
        $this->assertSame('kontakt', $out['route']);
    }
}
