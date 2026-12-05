<?php

namespace Mixality\Reporter\Tests\Unit;

use Mixality\Reporter\Support\Signer;
use PHPUnit\Framework\TestCase;

class SignerTest extends TestCase
{
    private const SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const PAYLOAD = '{"kind":"bug","title":"Nefunguje formulár","text":"Po kliknutí na Odoslať sa nič nestane.","page_url":"https://web-zakaznika.sk/kontakt","reporter":{"name":"Jana Nováková","email":"jana@firma.sk"},"files":[{"name":"obrazovka.png","sha256":"50f5efa54ee331566ef3878df26559f4e99a850adc83dcbaeff96eb334d34979"}]}';

    public function test_post_signature_matches_the_example_from_docs(): void
    {
        $this->assertSame('29173ed7ef57783cc9af7cbf5979f1b2626bb79d96ba746c836bab5e89d7a52b', hash('sha256', self::PAYLOAD));

        $signature = (new Signer(self::SECRET))
            ->sign('POST', '/api/v1/site/requests', '1790000000', 'k3J9xQ2mVb7LtR5wZp0Hs8Yd', self::PAYLOAD);

        $this->assertSame('1195debb902b86055a88ead3c0f64f271db1b46ebf785dc22cdfbb196f201e16', $signature);
    }

    public function test_get_signature_matches_the_example_from_docs(): void
    {
        $signature = (new Signer(self::SECRET))
            ->sign('GET', '/api/v1/site/requests?email=jana%40firma.sk', '1790000000', 'k3J9xQ2mVb7LtR5wZp0Hs8Yd', '');

        $this->assertSame('4e2aa6e75c5214cc5f1ecb7afe31d11c205be49e932ae022b6d8e0fe68ac1f09', $signature);
    }

    public function test_attachment_hash_from_docs(): void
    {
        $this->assertSame('50f5efa54ee331566ef3878df26559f4e99a850adc83dcbaeff96eb334d34979', hash('sha256', 'obsah-prilohy'));
    }

    public function test_canonical_string_has_five_lines_and_no_trailing_newline(): void
    {
        $canonical = Signer::canonical('get', '/x', '1', 'n', '');

        $this->assertSame(
            "GET\n/x\n1\nn\ne3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
            $canonical
        );
        $this->assertStringEndsNotWith("\n", $canonical);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (new Signer('s'))->sign('GET', '/x', '1', 'n', ''));
    }
}
