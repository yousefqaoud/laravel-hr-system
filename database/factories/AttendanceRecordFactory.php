<?php

namespace Database\Factories;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceRecord> */
class AttendanceRecordFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $date = Carbon::instance(fake()->dateTimeBetween('-1 month', 'now'));
        $checkIn = $date->copy()->setTime(9, 0);

        return [
            'employee_id' => Employee::factory(),
            'date' => $date->toDateString(),
            'check_in_at' => $checkIn,
            'check_out_at' => $checkIn->copy()->addHours(8),
        ];
    }
}
