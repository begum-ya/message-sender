<?php

namespace Tests\Unit;

use App\Models\MessageDelivery;
use App\Services\WebhookMessageGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebhookMessageGatewayTest extends TestCase
{
    public function test_returns_message_id_from_json(): void
    {
        Http::fake([
            '*' => Http::response(['messageId' => 'm-123'], 200),
        ]);

        $gw = new WebhookMessageGateway('http://example.test');
        $id = $gw->send(MessageDelivery::factory()->make());
        $this->assertSame('m-123', $id);
    }

    public function test_uses_header_when_json_missing(): void
    {
        Http::fake(function () {
            return Http::response([], 200, ['X-Message-Id' => 'm-hdr']);
        });

        $gw = new WebhookMessageGateway('http://example.test');
        $id = $gw->send(MessageDelivery::factory()->make());
        $this->assertSame('m-hdr', $id);
    }

    public function test_fallback_uuid_when_both_missing(): void
    {
        Http::fake([ '*' => Http::response([], 200) ]);

        $gw = new WebhookMessageGateway('http://example.test');
        $id = $gw->send(MessageDelivery::factory()->make());
        $this->assertTrue(Str::isUuid($id));
    }

    public function test_throws_on_non_2xx(): void
    {
        Http::fake([ '*' => Http::response([], 500) ]);

        $this->expectException(\RuntimeException::class);

        $gw = new WebhookMessageGateway('http://example.test');
        $gw->send(MessageDelivery::factory()->make());
    }
}
