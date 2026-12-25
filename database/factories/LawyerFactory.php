<?php

namespace Database\Factories;

use App\Models\Lawyer;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lawyer>
 */
class LawyerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'full_name' => 'Dr. '.fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('7#######'),
            'is_active' => true,
        ];
    }
}
