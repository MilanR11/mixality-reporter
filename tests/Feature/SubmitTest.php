<?php

namespace Mixality\Reporter\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mixality\Reporter\Context\ContextBuilder;
use Mixality\Reporter\Support\Signer;
use Mixality\Reporter\Tests\TestCase;

class SubmitTest extends TestCase
{
    private const CREATED = ['request' => ['title' => 'x', 'status' => 'received', 'status_label' => 'Prijatá', 'created_at' => '2026-12-13T12:00:00+00:00']];

    protected function setUp(): void
    {
        parent::setUp();

        $this->allowReporting();
        Carbon::setTestNow(Carbon::createFromTimestampUTC(1790000000));
        Http::fake(['*' => Http::response(self::CREATED, 201)]);
    }

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function form(array $extra = []): array
    {
        return $extra + [
            'kind' => 'bug',
            'title' => 'Nefunguje formulár',
            'text' => 'Po kliknutí na Odoslať sa nič nestane.',
            'page_url' => 'https://web-zakaznika.sk/kontakt',
        ];
    }

    /** @return array<string, array{contents: string, filename: ?string}> */
    private function parts(Request $request): array
    {
        $parts = [];
        foreach ($request->data() as $part) {
            $parts[$part['name']][] = ['contents' => $part['contents'], 'filename' => $part['filename'] ?? null];
        }

        return $parts;
    }

    public function test_submit_with_attachment_matches_the_signed_example_from_docs(): void
    {
        // The signed example of the docs has no context (the versions would always be there).
        $this->app->instance(ContextBuilder::class, new class extends ContextBuilder
        {
            public function build(\Illuminate\Http\Request $submit, ?\Illuminate\Contracts\Auth\Authenticatable $user): array
            {
                return [];
            }
        });
        Str::createRandomStringsUsing(fn () => 'k3J9xQ2mVb7LtR5wZp0Hs8Yd');
        $file = UploadedFile::fake()->createWithContent('obrazovka.png', 'obsah-prilohy');

        $response = $this->actingAs($this->reporterUser())
            ->postJson('/mixality-reporter', $this->form(['files' => [$file]]));

        $response->assertCreated()->assertJson(['ok' => true, 'message' => 'Ďakujeme, hlásenie bolo odoslané.']);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $parts = $this->parts($request);

            return $request->method() === 'POST'
                && $request->url() === 'https://app.test/api/v1/site/requests'
                && $request->header('X-Mixality-Key') === [self::KEY]
                && $request->header('X-Mixality-Timestamp') === ['1790000000']
                && $request->header('X-Mixality-Nonce') === ['k3J9xQ2mVb7LtR5wZp0Hs8Yd']
                && $request->header('X-Mixality-Signature') === ['1195debb902b86055a88ead3c0f64f271db1b46ebf785dc22cdfbb196f201e16']
                && $request->header('Accept') === ['application/json']
                && $request->isMultipart()
                && $parts['payload'][0]['contents'] === '{"kind":"bug","title":"Nefunguje formulár","text":"Po kliknutí na Odoslať sa nič nestane.","page_url":"https://web-zakaznika.sk/kontakt","reporter":{"name":"Jana Nováková","email":"jana@firma.sk"},"files":[{"name":"obrazovka.png","sha256":"50f5efa54ee331566ef3878df26559f4e99a850adc83dcbaeff96eb334d34979"}]}'
                && $parts['files[]'][0]['contents'] === 'obsah-prilohy'
                && $parts['files[]'][0]['filename'] === 'obrazovka.png';
        });
    }

    public function test_signature_is_computed_from_the_payload_and_path_that_are_sent(): void
    {
        $this->actingAs($this->reporterUser())
            ->postJson('/mixality-reporter', $this->form())
            ->assertCreated();

        Http::assertSent(function (Request $request) {
            $payload = $this->parts($request)['payload'][0]['contents'];
            $expected = (new Signer(self::SECRET))->sign(
                'POST',
                '/api/v1/site/requests',
                $request->header('X-Mixality-Timestamp')[0],
                $request->header('X-Mixality-Nonce')[0],
                $payload
            );

            return $request->header('X-Mixality-Signature') === [$expected]
                && json_decode($payload, true)['files'] === [];
        });
    }

    public function test_path_prefix_of_the_app_is_part_of_the_signed_path(): void
    {
        config(['mixality-reporter.url' => 'https://x.test/sub/']);

        $this->actingAs($this->reporterUser())->postJson('/mixality-reporter', $this->form())->assertCreated();

        Http::assertSent(function (Request $request) {
            $payload = $this->parts($request)['payload'][0]['contents'];
            $signature = (new Signer(self::SECRET))->sign(
                'POST',
                '/sub/api/v1/site/requests',
                $request->header('X-Mixality-Timestamp')[0],
                $request->header('X-Mixality-Nonce')[0],
                $payload
            );

            return $request->url() === 'https://x.test/sub/api/v1/site/requests'
                && $request->header('X-Mixality-Signature') === [$signature];
        });
    }

    public function test_every_call_uses_a_new_nonce(): void
    {
        $user = $this->reporterUser();
        $this->actingAs($user)->postJson('/mixality-reporter', $this->form())->assertCreated();
        $this->actingAs($user)->postJson('/mixality-reporter', $this->form())->assertCreated();

        $nonces = [];
        Http::assertSent(function (Request $request) use (&$nonces) {
            $nonces[] = $request->header('X-Mixality-Nonce')[0];

            return true;
        });

        $this->assertCount(2, array_unique($nonces));
        foreach ($nonces as $nonce) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{16,64}$/', $nonce);
        }
    }

    public function test_reporter_comes_from_the_logged_in_user_even_if_the_form_sends_another(): void
    {
        $this->actingAs($this->reporterUser())
            ->postJson('/mixality-reporter', $this->form([
                'email' => 'hacker@x.sk',
                'name' => 'Hacker',
                'reporter' => ['email' => 'hacker@x.sk', 'name' => 'Hacker'],
            ]))
            ->assertCreated();

        Http::assertSent(function (Request $request) {
            $payload = json_decode($this->parts($request)['payload'][0]['contents'], true);

            return $payload['reporter'] === ['name' => 'Jana Nováková', 'email' => 'jana@firma.sk'];
        });
    }

    public function test_user_without_email_cannot_report(): void
    {
        $this->actingAs($this->reporterUser(email: ''))
            ->postJson('/mixality-reporter', $this->form())
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_page_url_is_dropped_when_invalid(): void
    {
        $this->actingAs($this->reporterUser())
            ->postJson('/mixality-reporter', $this->form(['page_url' => 'javascript:alert(1)']))
            ->assertCreated();

        Http::assertSent(fn (Request $request) => ! array_key_exists('page_url', json_decode($this->parts($request)['payload'][0]['contents'], true)));
    }

    public function test_docx_and_xlsx_attachments_pass(): void
    {
        $this->actingAs($this->reporterUser())
            ->postJson('/mixality-reporter', $this->form(['files' => [
                UploadedFile::fake()->createWithContent('zmluva.docx', "PK\x03\x04docx"),
                UploadedFile::fake()->createWithContent('tabulka.xlsx', "PK\x03\x04xlsx"),
            ]]))
            ->assertCreated();

        Http::assertSent(fn (Request $request) => count($this->parts($request)['files[]']) === 2);
    }
}
