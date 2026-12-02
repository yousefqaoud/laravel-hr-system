<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'department_id' => Department::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'position' => fake()->randomElement([
                'Software Developer', 'Senior Developer', 'Accountant',
                'HR Officer', 'Marketing Specialist', 'Sales Representative',
                'Operations Coordinator', 'Support Agent', 'Designer',
            ]),
            'hire_date' => fake()->dateTimeBetween('-6 years', '-1 month')->format('Y-m-d'),
            'salary' => fake()->numberBetween(800, 4500),
            'status' => Employee::STATUS_ACTIVE,
        ];
    }

    public function onLeave(): static
    {
        return $this->state(fn () => ['status' => Employee::STATUS_ON_LEAVE]);
    }

    public function terminated(): static
    {
        return $this->state(fn () => ['status' => Employee::STATUS_TERMINATED]);
    }
}
