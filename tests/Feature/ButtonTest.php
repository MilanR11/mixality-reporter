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

    private function htmlWithReports(): string
    {
        config(['mixality-reporter.my_reports' => true]);
        // routes of "my reports" are registered at boot: register them again for this test
        (new \Mixality\Reporter\ReporterServiceProvider($this->app))->boot();
        app('router')->getRoutes()->refreshNameLookups();

        return $this->html();
    }

    public function test_root_has_detail_action_and_image_urls_with_placeholders(): void
    {
        $html = $this->htmlWithReports();

        $zeros = str_repeat('0', 32);
        $this->assertStringContainsString('data-detail-url="http://localhost/mixality-reporter/moje/'.$zeros.'"', $html);
        $this->assertStringContainsString('data-action-url="http://localhost/mixality-reporter/akcia/'.$zeros.'"', $html);
        $this->assertStringContainsString('data-image-url="http://localhost/mixality-reporter/obrazok/'.$zeros.'/__ID__"', $html);
    }

    public function test_no_inline_text_for_steps_in_package(): void
    {
        $lang = file_get_contents(__DIR__.'/../../lang/sk/messages.php');

        foreach (['Testuje sa', 'Pracuje sa', 'Čaká na vás'] as $step) {
            $this->assertStringNotContainsString($step, $lang);
        }
    }

    public function test_script_guards_global_listeners(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('window.__mxrBoot', $html);
        $this->assertStringContainsString('livewire:navigated', $html);
        $this->assertSame(1, substr_count($html, "window.addEventListener('error'"));
    }

    public function test_reports_assets_render_cards_as_text_only(): void
    {
        $html = $this->htmlWithReports();

        $this->assertStringContainsString('renderTimeline', $html);
        $this->assertStringContainsString('renderCards', $html);
        $this->assertStringNotContainsString('innerHTML', $html);
    }

    public function test_dialog_closes_on_click_outside(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('data-mxr-backdrop-close', $html);
        $this->assertStringContainsString('getBoundingClientRect', $html);
    }

    public function test_card_images_can_be_enlarged(): void
    {
        $html = $this->htmlWithReports();

        $this->assertStringContainsString('mxr-zoom', $html);
        $this->assertStringContainsString('function zoom(', $html);
    }

    public function test_hover_text_is_readable(): void
    {
        $this->assertStringContainsString('.mxr-open:hover{background:#111827;color:#fff', $this->html());
    }

    public function test_renderer_has_original_section_and_archive(): void
    {
        $html = $this->htmlWithReports();

        $this->assertStringContainsString("section === 'original'", $html);
        $this->assertStringContainsString('r.archived', $html);
        $this->assertStringContainsString('mxr-archive', $html);
    }

    public function test_ios_can_pick_screenshot_from_gallery(): void
    {
        $html = $this->htmlWithReports();

        $this->assertStringContainsString('data-mxr-pick-input', $html);
        $this->assertStringContainsString('Priložiť snímku z galérie', $html);
    }

    public function test_screenshot_can_be_drawn_on_and_written_into(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('window.mxrEditor', $html);
        foreach (['Kresliť a písať', 'Pero', 'Šípka', 'Krúžok', 'Obdĺžnik', 'Text', 'Späť', 'Hotovo'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringNotContainsString('innerHTML', $html);
        $this->assertStringNotContainsString('mixality-reporter::messages.', $html);
    }

    /** Writes the rendered button for scripts/skuska-editora.mjs. */
    public function test_dump_page_for_browser_check(): void
    {
        $file = getenv('MXR_DUMP');
        if (! $file) {
            $this->markTestSkipped('only for the browser check');
        }
        file_put_contents($file, '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><h1>Skúšobná stránka</h1>'.$this->html().'</body></html>');
        $this->assertFileExists($file);
    }
}
