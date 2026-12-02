<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()).' Department '.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->sentence(),
            'manager_id' => null,
        ];
    }
}
