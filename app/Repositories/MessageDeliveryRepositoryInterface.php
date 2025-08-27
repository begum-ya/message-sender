<?php

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Models\MessageDelivery;

interface MessageDeliveryRepositoryInterface
{
    public function getPending(): Collection;

    public function markSent(MessageDelivery $delivery, string $providerMessageId): void;

    public function markFailed(MessageDelivery $delivery, string $error): void;

    public function listSentIds(int $perPage = 50): LengthAwarePaginator;

    public function listSentFull(int $perPage = 50): LengthAwarePaginator;
}
