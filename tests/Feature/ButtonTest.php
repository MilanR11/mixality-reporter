<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Mixality\Reporter\Tests\TestCase;

/** Vzhľad a dáta tlačidla „Nahlásiť“ (logo Mixality, adresy pre okno). */
class ButtonTest extends TestCase
{
    private function html(): string
    {
        $this->allowReporting();
        $this->actingAs($this->reporterUser());

        return Blade::render('<x-mixality-reporter::button />');
    }

    public function test_button_contains_mixality_logo_and_label(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('class="mxr-logo"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*class="mxr-open"[^>]*aria-label="[^"]+"/', $html);
        $this->assertStringNotContainsString('M12 7v4M12 14h.01', $html); // stará bublina s výkričníkom
    }

    public function test_logo_gradient_ids_are_prefixed(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('id="mxr-visorGrad"', $html);
        $this->assertStringContainsString('url(#mxr-visorGrad)', $html);
        $this->assertDoesNotMatchRegularExpression('/id="visorGrad"/', $html);
        $this->assertStringNotContainsString('<title>', $html);
    }
}
