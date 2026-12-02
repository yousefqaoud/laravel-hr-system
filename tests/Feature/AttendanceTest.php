<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $employeeUser;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->employeeUser = User::factory()->employee()->create();
        $this->employee = Employee::factory()->create(['user_id' => $this->employeeUser->id]);
    }

    public function test_employee_can_check_in_and_out(): void
    {
        Sanctum::actingAs($this->employeeUser);

        $this->postJson('/api/attendance/check-in')
            ->assertCreated()
            ->assertJsonPath('data.employee_id', $this->employee->id);

        $this->postJson('/api/attendance/check-out')
            ->assertOk()
            ->assertJsonPath('data.employee_id', $this->employee->id);

        $this->assertNotNull(AttendanceRecord::first()->check_out_at);
    }

    public function test_second_check_in_same_day_returns_422(): void
    {
        Sanctum::actingAs($this->employeeUser);

        $this->postJson('/api/attendance/check-in')->assertCreated();
        $this->postJson('/api/attendance/check-in')->assertStatus(422);
    }

    public function test_check_out_without_check_in_returns_422(): void
    {
        Sanctum::actingAs($this->employeeUser);

        $this->postJson('/api/attendance/check-out')->assertStatus(422);
    }

    public function test_employee_sees_only_own_attendance(): void
    {
        AttendanceRecord::factory()->create(['employee_id' => $this->employee->id, 'date' => now()->subDays(2)->toDateString()]);
        AttendanceRecord::factory()->create(['employee_id' => $this->employee->id, 'date' => now()->subDays(4)->toDateString()]);
        AttendanceRecord::factory()->count(3)->create();
        Sanctum::actingAs($this->employeeUser);

        // Factory dates are random, so just assert every returned row is theirs.
        $rows = $this->getJson('/api/attendance?per_page=100')->assertOk()->json('data');
        foreach ($rows as $row) {
            $this->assertSame($this->employee->id, $row['employee_id']);
        }
    }

    public function test_summary_math_for_a_month(): void
    {
        $month = now()->format('Y-m');
        // Two days: 8h and 4h = 12h total, 2 days present.
        AttendanceRecord::factory()->create([
            'employee_id' => $this->employee->id,
            'date' => now()->startOfMonth()->toDateString(),
            'check_in_at' => now()->startOfMonth()->setTime(9, 0),
            'check_out_at' => now()->startOfMonth()->setTime(17, 0),
        ]);
        AttendanceRecord::factory()->create([
            'employee_id' => $this->employee->id,
            'date' => now()->startOfMonth()->addDay()->toDateString(),
            'check_in_at' => now()->startOfMonth()->addDay()->setTime(9, 0),
            'check_out_at' => now()->startOfMonth()->addDay()->setTime(13, 0),
        ]);

        Sanctum::actingAs(User::factory()->manager()->create());
        $data = $this->getJson("/api/attendance/summary?month={$month}")
            ->assertOk()
            ->json('data.employees');

        $row = collect($data)->firstWhere('employee_id', $this->employee->id);
        $this->assertSame(2, $row['days_present']);
        $this->assertEquals(12.0, (float) $row['total_hours']);
    }
}
