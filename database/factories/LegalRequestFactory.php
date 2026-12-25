<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\LegalRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalRequest>
 */
class LegalRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'tenant_id' => fn (array $attributes) => Client::withoutTenancy()->find($attributes['client_id'])->tenant_id,
            'type' => 'consultation',
            'reason' => 'Consulta general sobre '.fake()->word(),
            'status' => 'new',
        ];
    }
}
