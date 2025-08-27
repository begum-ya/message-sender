<?php

namespace App\Repositories;

use App\Models\MessageDelivery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentMessageDeliveryRepository implements MessageDeliveryRepositoryInterface
{
    /**
     * Bekleyen (pending) kayıtları id sırasıyla getirir.
     */
    public function getPending(): Collection
    {
        return MessageDelivery::query()
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();
    }

    /**
     * Başarılı gönderimi işaretler.
     */
    public function markSent(MessageDelivery $delivery, string $providerMessageId): void
    {
        $delivery->update([
            'status'               => 'sent',
            'provider_message_id'  => $providerMessageId,
            'sent_at'              => now(),
            'error_message'        => null,
        ]);
    }

    /**
     * Başarısız gönderimi işaretler.
     */
    public function markFailed(MessageDelivery $delivery, string $error): void
    {
        $delivery->update([
            'status'        => 'failed',
            'error_message' => $error,
        ]);
    }

    /**
     * Gönderilmiş kayıtların yalnız provider_message_id listesini sayfalı döner.
     */
    public function listSentIds(int $perPage = 50): LengthAwarePaginator
    {
        return MessageDelivery::query()
            ->where('status', 'sent')
            ->whereNotNull('provider_message_id')
            ->orderByDesc('sent_at')
            ->select(['provider_message_id'])
            ->paginate($perPage);
    }

    /**
     * Gönderilmiş kayıtların tüm alanlarını sayfalı döner.
     */
    public function listSentFull(int $perPage = 50): LengthAwarePaginator
    {
        return MessageDelivery::query()
            ->where('status', 'sent')
            ->orderByDesc('sent_at')
            ->paginate($perPage);
    }
}
