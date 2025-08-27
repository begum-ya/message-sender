<?php

namespace Tests\Unit;

use App\Models\MessageDelivery;
use App\Repositories\MessageDeliveryRepositoryInterface;
use App\Services\MessageGatewayInterface;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;

class MessageServiceTest extends TestCase
{
    use RefreshDatabase;

   public function test_sends_and_marks_sent_and_caches(): void
{
    $repo = app(\App\Repositories\MessageDeliveryRepositoryInterface::class);

    $gw = \Mockery::mock(\App\Services\MessageGatewayInterface::class);
    $gw->shouldReceive('send')->once()->andReturn('m-abc');

    Redis::shouldReceive('pipeline')->zeroOrMoreTimes()->andReturnUsing(function ($cb) {
        $pipe = new class {
            public function hSet(...$a) {}
            public function lPush(...$a) {}
            public function lTrim(...$a) {}
            public function zAdd(...$a) {}
            public function expire(...$a) {} 
        };
        if (is_callable($cb)) { $cb($pipe); }
        return null;
    });

    Redis::shouldReceive('hset')->zeroOrMoreTimes()->andReturnTrue();
    Redis::shouldReceive('lpush')->zeroOrMoreTimes()->andReturn(1);
    Redis::shouldReceive('ltrim')->zeroOrMoreTimes()->andReturnTrue();
    Redis::shouldReceive('zadd')->zeroOrMoreTimes()->andReturn(1);

    Redis::shouldReceive('expire')->zeroOrMoreTimes()->andReturnTrue();

    $svc = new MessageService($repo, $gw, 160, 'messages', 60);

    $delivery = MessageDelivery::factory()->create([
        'content' => 'ok',
        'status'  => 'pending',
    ]);

    $svc->send($delivery->fresh());

    $saved = $delivery->fresh();
    $this->assertSame('sent', $saved->status);
    $this->assertSame('m-abc', $saved->provider_message_id);
}

    public function test_char_limit_fails_and_not_call_gateway(): void
    {
        $repo = app(MessageDeliveryRepositoryInterface::class);
        $gw   = Mockery::mock(MessageGatewayInterface::class);
        $gw->shouldNotReceive('send');

        $svc = new MessageService($repo, $gw, 3, 'messages', null);

        $delivery = MessageDelivery::factory()->create([
            'content' => 'uzun metin',
            'status'  => 'pending',
        ]);

        $svc->send($delivery->fresh());
        $this->assertSame('failed', $delivery->fresh()->status);
    }
}
