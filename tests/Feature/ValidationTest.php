<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Mixality\Reporter\Tests\TestCase;

class ValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->allowReporting();
        Http::fake(['*' => Http::response([], 201)]);
    }

    private function send(array $data)
    {
        return $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', $data + [
            'kind' => 'bug', 'title' => 'Názov', 'text' => 'Popis',
        ]);
    }

    private function assertRejected($response, string $field): void
    {
        $response->assertStatus(422)->assertJsonPath('ok', false)->assertJsonStructure(['errors' => [$field]]);
        $this->assertStringNotContainsString('validation.', $response->getContent());
        Http::assertNothingSent();
    }

    public function test_missing_text_and_title_from_the_first_sentence(): void
    {
        $response = $this->send(['title' => '  ', 'text' => '']);

        $response->assertStatus(422)->assertJsonStructure(['errors' => ['text']]);
        Http::assertNothingSent();

        $this->assertSame('Nejde mi uložiť faktúru', \Mixality\Reporter\Support\Title::from("Nejde mi uložiť faktúru. Klikám a nič.\nDruhý riadok"));
        $this->assertLessThanOrEqual(91, mb_strlen(\Mixality\Reporter\Support\Title::from(str_repeat('veľmi dlhá veta ', 30))));
    }

    public function test_bad_kind(): void
    {
        $this->assertRejected($this->send(['kind' => 'hack']), 'kind');
    }

    public function test_title_longer_than_255(): void
    {
        $this->assertRejected($this->send(['title' => str_repeat('á', 256)]), 'title');
    }

    public function test_text_longer_than_10000(): void
    {
        $this->assertRejected($this->send(['text' => str_repeat('a', 10001)]), 'text');
    }

    public function test_six_files(): void
    {
        $files = array_map(fn ($i) => UploadedFile::fake()->createWithContent("a$i.txt", 'x'), range(1, 6));

        $this->assertRejected($this->send(['files' => $files]), 'files');
    }

    public function test_file_over_10_mb(): void
    {
        $this->assertRejected($this->send(['files' => [UploadedFile::fake()->create('velky.pdf', 10241)]]), 'files');
    }

    public function test_forbidden_types(): void
    {
        foreach ([
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->createWithContent('a.exe', 'MZ'),
            UploadedFile::fake()->createWithContent('a.html', '<html></html>'),
            UploadedFile::fake()->createWithContent('a.php', '<?php'),
        ] as $file) {
            $this->assertRejected($this->send(['files' => [$file]]), 'files');
        }
    }

    public function test_renamed_svg_and_html_are_rejected_by_content(): void
    {
        $this->assertRejected($this->send(['files' => [UploadedFile::fake()->createWithContent('a.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>')]]), 'files');
        $this->assertRejected($this->send(['files' => [UploadedFile::fake()->createWithContent('a.txt', "<!DOCTYPE html>\n<html><body>x</body></html>")]]), 'files');
    }

    public function test_total_over_limit(): void
    {
        $files = array_map(fn ($i) => UploadedFile::fake()->createWithContent("b$i.pdf", str_repeat('a', 9500000)), range(1, 3));

        $response = $this->send(['files' => $files]);

        $this->assertRejected($response, 'files');
    }

    public function test_long_file_name_is_shortened_with_extension_kept(): void
    {
        $name = str_repeat('a', 300).'.png';

        $this->send(['files' => [UploadedFile::fake()->createWithContent($name, 'x')]])->assertCreated();

        Http::assertSent(function ($request) {
            foreach ($request->data() as $part) {
                if ($part['name'] === 'files[]') {
                    return mb_strlen($part['filename']) === 200 && str_ends_with($part['filename'], '.png');
                }
            }

            return false;
        });
    }
}
