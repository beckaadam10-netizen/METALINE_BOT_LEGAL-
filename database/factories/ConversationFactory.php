<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Conversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'tenant_id' => fn (array $attributes) => Client::withoutTenancy()->find($attributes['client_id'])->tenant_id,
            'status' => 'open',
            'mode' => 'bot',
            'state' => 'idle',
            'last_inbound_at' => now(),
            'window_expires_at' => now()->addDay(),
        ];
    }
}
