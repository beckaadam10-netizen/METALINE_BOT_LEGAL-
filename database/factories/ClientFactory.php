<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'wa_id' => '5917'.fake()->unique()->numerify('#######'),
            'whatsapp_name' => fake()->firstName(),
            'full_name' => fake()->name(),
            'contact_phone' => fake()->numerify('7#######'),
        ];
    }
}
