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

    public function test_button_is_the_head_of_mixo_and_opens_at_the_first_click(): void
    {
        $html = $this->html();

        $this->assertMatchesRegularExpression('/<button[^>]*class="mxr-fab"[^>]*aria-label="[^"]+"/', $html);
        $this->assertStringContainsString('/mixality-reporter/subor/hlava.webp', $html);
        $this->assertStringContainsString('on(opener, function () { open(viewHome); });', $html);
        // styles never touch the page of the customer: every rule belongs to the window or to the button
        preg_match('/<style>(.*?)<\/style>/s', $html, $m);
        $css = preg_replace(['/@font-face\{[^}]*\}/', '/@media[^{]*\{/'], '', $m[1]);
        preg_match_all('/(?:^|[}\n])([^{}@\n]+)\{/', $css, $rules);
        foreach ($rules[1] as $rule) {
            foreach (explode(',', $rule) as $selector) {
                $this->assertMatchesRegularExpression('/^\s*\.mxr-(win|fab|badge)/', $selector);
            }
        }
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

        foreach (['Testuje sa', 'Pracuje sa'] as $step) {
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

    public function test_dialog_closes_on_click_outside(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('getBoundingClientRect', $html);
    }

    public function test_card_images_can_be_enlarged(): void
    {
        $html = $this->htmlWithReports();

        $this->assertStringContainsString('.mxr-zoom', $html);
        $this->assertStringContainsString('function zoom(', $html);
    }

    public function test_screenshot_can_be_drawn_on_and_written_into(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('window.mxrEditor', $html);
        foreach (['Kresliť', 'Pero', 'Šípka', 'Krúžok', 'Obdĺžnik', 'Text', 'Späť', 'Hotovo'] as $label) {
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
        file_put_contents($file, '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><h1>Skúšobná stránka</h1>'.$this->htmlWithReports().'</body></html>');
        $this->assertFileExists($file);
    }
}
