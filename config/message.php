<?php

return [
    'provider_webhook'   => env('MESSAGE_PROVIDER_WEBHOOK'),
    'char_limit'         => (int) env('MESSAGE_CHAR_LIMIT', 160),
    'redis_namespace'    => env('MESSAGE_REDIS_NAMESPACE', 'messages'),
    'redis_ttl'          => (int) env('MESSAGE_REDIS_TTL', 604800),
    // "true"/"false" stringlerini bool'a çevir
    'prefer_redis_reads' => filter_var(env('MESSAGE_PREFER_REDIS_READS', true), FILTER_VALIDATE_BOOLEAN),
];
