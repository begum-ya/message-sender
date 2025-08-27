<?php

namespace App\Jobs;

use App\Models\MessageDelivery;
use App\Repositories\MessageDeliveryRepositoryInterface;
use App\Services\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis as RedisFacade;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;    // İş hata alırsa en fazla 3 deneme
    public int $timeout = 30; // İşin maksimum sn çalışma süresi

    public function __construct(public readonly int $deliveryId)
    {
        $this->onQueue('messages'); // Bu job "messages" kuyruğunda çalışsın
    }

    public function handle(MessageService $service, MessageDeliveryRepositoryInterface $repo): void
    {
        //5 saniyede en fazla 2 gönderim
        RedisFacade::throttle('messages:send')
            ->block(10)          // Slot boşalana kadar en fazla 10 sn bekle
            ->allow(2)->every(5) 
            ->then(function () use ($service) {

                $delivery = MessageDelivery::find($this->deliveryId);
                if (!$delivery || $delivery->status !== 'pending') {
                    return; // Yoksa hiçbir şey yapma 
                }

                // Asıl gönderim başarılı olursa DB'de sent işaretlenir ve Redis'e yazılır
                $service->send($delivery);

            }, function () {
                // Slot bulunamadı - 1 sn sonra tekrar dene
                $this->release(1);
            });
    }
}
