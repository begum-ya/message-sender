<?php

namespace App\Providers;

use App\Repositories\EloquentMessageDeliveryRepository;
use App\Repositories\MessageDeliveryRepositoryInterface;
use App\Services\MessageGatewayInterface;
use App\Services\MessageService;
use App\Services\WebhookMessageGateway;
use Illuminate\Support\ServiceProvider;

class MessageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository pattern
        $this->app->bind(MessageDeliveryRepositoryInterface::class, EloquentMessageDeliveryRepository::class);

        // Mesaj sağlayıcı (Webhook tabanlı gateway)
        $this->app->bind(MessageGatewayInterface::class, function ($app) {
            $endpoint = (string) config('message.provider_webhook');
            return new WebhookMessageGateway($endpoint);
        });

        // Domain servisi 
        $this->app->bind(MessageService::class, function ($app) {
            $repo     = $app->make(MessageDeliveryRepositoryInterface::class);
            $gateway  = $app->make(MessageGatewayInterface::class);
            $charLimit = (int) config('message.char_limit', 160);
            $ns        = (string) config('message.redis_namespace', 'messages');

            // TTL: sayı değilse/null ise devre dışı bırak 
            $ttlRaw = config('message.redis_ttl');           
            $ttl    = is_numeric($ttlRaw) ? (int) $ttlRaw : null;
            if ($ttl !== null && $ttl <= 0) {
                $ttl = null;
            }

            return new MessageService($repo, $gateway, $charLimit, $ns, $ttl);
        });
    }

    public function boot(): void
    {
    }
}
