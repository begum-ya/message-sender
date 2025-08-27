<?php

namespace Tests\Unit;

use App\Jobs\SendMessageJob;
use App\Models\MessageDelivery;
use App\Repositories\MessageDeliveryRepositoryInterface;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;

class SendMessageJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_calls_service_send_when_throttle_allows(): void
    {
        // Redis::throttle zincirini basitçe "hemen çalıştır" şeklinde taklit et.
        $throttleMock = new class {
            public function block($s){ return $this; }
            public function allow($n){ return $this; }
            public function every($n){ return $this; }
            public function then($ok, $fail){ $ok(); }
        };
        Redis::shouldReceive('throttle')->once()->with('messages:send')->andReturn($throttleMock);

        $svc = Mockery::mock(MessageService::class);
        $svc->shouldReceive('send')->once();

        $repo = app(MessageDeliveryRepositoryInterface::class);

        $delivery = MessageDelivery::factory()->create(['status' => 'pending']);
        $job = new SendMessageJob($delivery->id);

        // handle() doğrudan çağrılır (worker olmadan).
        $job->handle($svc, $repo);
    }
}
