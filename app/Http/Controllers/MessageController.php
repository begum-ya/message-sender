<?php

namespace App\Http\Controllers;

use App\Repositories\MessageDeliveryRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Redis;

class MessageController extends Controller
{
    /**
     * DB'den gönderilmiş mesajların provider ID'lerini sayfalı döner.
     */
    public function sentIds(Request $request, MessageDeliveryRepositoryInterface $repo)
    {
        $perPage = (int) $request->query('per_page', 50);
        $page = $repo->listSentIds($perPage);

        $ids = collect($page->items())
            ->pluck('provider_message_id')
            ->filter()
            ->values();

        return response()->json([
            'data'         => $ids,
            'count'        => $page->total(),
            'current_page' => $page->currentPage(),
            'per_page'     => $page->perPage(),
        ]);
    }

    /**
     * DB'den gönderilmiş mesajların tüm alanlarını sayfalı döner.
     */
    public function sentFull(Request $request, MessageDeliveryRepositoryInterface $repo)
    {
        $perPage = (int) $request->query('per_page', 50);
        $page = $repo->listSentFull($perPage);

        return response()->json($page);
    }

    /**
     * Son gönderilen provider ID'leri (önce Redis, yoksa DB).
     */
    public function recentSentIds(Request $request, MessageDeliveryRepositoryInterface $repo)
    {
        $limit = (int) $request->query('limit', 50);
        $limit = max(1, min($limit, 1000));

        $preferRedis = (bool) config('message.prefer_redis_reads', true);
        $ns = (string) config('message.redis_namespace', 'messages');

        $data = [];
        if ($preferRedis) {
            $data = Redis::lrange("$ns:sent:ids", 0, $limit - 1) ?: [];
        }

        if (empty($data)) {
            $page = $repo->listSentIds($limit);
            $data = collect($page->items())
                ->pluck('provider_message_id')
                ->filter()
                ->values()
                ->all();
        }

        return response()->json([
            'data'  => array_values($data),
            'count' => count($data),
        ]);
    }
}
