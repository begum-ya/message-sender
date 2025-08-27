<?php

namespace App\Services;

use App\Models\MessageDelivery;

interface MessageGatewayInterface
{
    /**
     * Sends the message to the provider and returns provider messageId.
     * Should throw an exception on non-200 responses or invalid payloads.
     */
    public function send(MessageDelivery $delivery): string;
}
