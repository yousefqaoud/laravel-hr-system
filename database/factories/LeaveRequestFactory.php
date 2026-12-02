<?php

namespace Database\Factories;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveRequest> */
class LeaveRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = Carbon::instance(fake()->dateTimeBetween('now', '+1 month'));

        return [
            'employee_id' => Employee::factory(),
            'type' => LeaveType::Annual,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(2)->toDateString(),
            'days' => 3,
            'reason' => fake()->sentence(),
            'status' => LeaveStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => LeaveStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function days(int $days): static
    {
        return $this->state(fn (array $attrs) => [
            'days' => $days,
            'end_date' => Carbon::parse($attrs['start_date'])->addDays($days - 1)->toDateString(),
        ]);
    }
}
