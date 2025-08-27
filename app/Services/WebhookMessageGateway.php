<?php

namespace App\Services;

use App\Models\MessageDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WebhookMessageGateway implements MessageGatewayInterface
{
    public function __construct(private readonly string $endpoint) {}

    /**
     * Mesajı sağlayıcıya gönderir, provider_message_id döndürür.
     *
     * @throws \RuntimeException HTTP hata kodu geldiğinde
     */
    public function send(MessageDelivery $delivery): string
    {
        $response = Http::withHeaders(['Accept' => 'application/json'])
            ->post($this->endpoint, [
                'to'   => $delivery->recipient_phone,
                'text' => $delivery->content,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Provider HTTP kodu: '.$response->status());
        }

        // JSON body - Header - Fallback UUID
        $messageId = $response->json('messageId')
            ?: $response->header('X-Message-Id')
            ?: (string) Str::uuid();

        return $messageId;
    }
}
