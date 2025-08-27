<?php

namespace App\Services;

use App\Models\MessageDelivery;
use App\Repositories\MessageDeliveryRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class MessageService
{
    public function __construct(
        private readonly MessageDeliveryRepositoryInterface $repository,
        private readonly MessageGatewayInterface $gateway,
        private readonly int $charLimit = 160,
        private readonly string $redisNamespace = 'messages',
        private readonly ?int $ttlSeconds = null,
    ) {}

     /**
     * Tek bir mesajı gönderir; DB'yi günceller ve Redis'e cache'ler.
     */
    public function send(MessageDelivery $delivery): void
    {
        if (mb_strlen($delivery->content) > $this->charLimit) {
            $this->repository->markFailed($delivery, "Content exceeds {$this->charLimit} chars");
            return;
        }

        try {
            $providerMessageId = $this->gateway->send($delivery);
            $this->repository->markSent($delivery, $providerMessageId);
            $this->cacheSent($delivery->id, $providerMessageId);
        } catch (\Throwable $e) {
            Log::error('Message send failed', [
                'delivery_id' => $delivery->id,
                'error' => $e->getMessage(),
            ]);
            $this->repository->markFailed($delivery, $e->getMessage());
        }
    }

    
     /**
     * Redis'e son gönderim bilgilerini yazar
     */
    private function cacheSent(int $dbId, string $providerMessageId): void
    {
        $ns = $this->redisNamespace;
        $tsIso = now()->toIso8601String();
        $ts = now()->getTimestamp();

        $key = "$ns:sent:$dbId";
        Redis::hset($key, 'message_id', $providerMessageId);
        Redis::hset($key, 'sent_at', $tsIso);

        if ($this->ttlSeconds) {
            Redis::expire($key, $this->ttlSeconds);
        }

        Redis::lpush("$ns:sent:ids", $providerMessageId);
        Redis::ltrim("$ns:sent:ids", 0, 999);

        Redis::zadd("$ns:sent:index", $ts, $providerMessageId);
    }
}
