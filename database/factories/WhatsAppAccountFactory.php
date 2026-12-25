<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\WhatsAppAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppAccount>
 */
class WhatsAppAccountFactory extends Factory
{
    protected $model = WhatsAppAccount::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'Línea principal',
            'phone_number_id' => fake()->unique()->numerify('1###############'),
            'waba_id' => fake()->numerify('2###############'),
            'display_phone_number' => '+591 7'.fake()->numerify('#######'),
            'access_token' => 'test-token-'.fake()->sha1(),
            'status' => 'active',
        ];
    }
}
