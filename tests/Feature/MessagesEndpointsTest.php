<?php

namespace Tests\Feature;

use App\Models\MessageDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagesEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sent_ids_endpoint(): void
    {
        MessageDelivery::factory()->count(2)->sent('m-1')->create();
        MessageDelivery::factory()->sent('m-2')->create();

        $res = $this->getJson('/api/messages/sent/ids?per_page=2')
            ->assertOk()
            ->json();

        $this->assertArrayHasKey('data', $res);
        $this->assertArrayHasKey('count', $res);
        $this->assertArrayHasKey('current_page', $res);
    }

    public function test_sent_full_endpoint(): void
    {
        MessageDelivery::factory()->count(3)->sent()->create();

        $this->getJson('/api/messages/sent?per_page=2')
            ->assertOk()
            ->assertJsonStructure([
                'current_page', 'data', 'per_page', 'total'
            ]);
    }
}
