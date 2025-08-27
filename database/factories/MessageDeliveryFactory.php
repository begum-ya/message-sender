<?php

namespace Database\Factories;

use App\Models\MessageDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageDeliveryFactory extends Factory
{
    protected $model = MessageDelivery::class;

    public function definition(): array
    {
        return [
            'recipient_phone' => $this->faker->e164PhoneNumber(),
            'content' => $this->faker->sentence(6),
            'status' => 'pending',
            'provider_message_id' => null,
            'sent_at' => null,
            'error_message' => null,
        ];
    }

     public function sent(string $pid = null): self
    {
        return $this->state(fn() => [
            'status' => 'sent',
            'provider_message_id' => $pid ?? 'm-'.$this->faker->uuid(),
            'sent_at' => now(),
        ]);
    }

    public function failed(string $msg = 'err'): self
    {
        return $this->state(fn() => [
            'status' => 'failed',
            'error_message' => $msg,
        ]);
    }
}
