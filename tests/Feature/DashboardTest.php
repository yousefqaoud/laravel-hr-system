<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_dashboard(): void
    {
        $department = Department::factory()->create();
        Department::factory()->create();
        $employees = Employee::factory()->count(3)->create(['department_id' => $department->id]);
        LeaveRequest::factory()->create(['employee_id' => $employees[0]->id]);
        LeaveRequest::factory()->approved()->create([
            'employee_id' => $employees[1]->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]);
        AttendanceRecord::factory()->create([
            'employee_id' => $employees[0]->id, 'date' => now()->toDateString(),
        ]);

        Sanctum::actingAs(User::factory()->manager()->create());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_employees', 3)
            ->assertJsonPath('data.total_departments', 2)
            ->assertJsonPath('data.pending_leave_requests', 1)
            ->assertJsonPath('data.employees_on_leave_today', 1)
            ->assertJsonPath('data.attendance_today', 1);
    }

    public function test_employee_cannot_view_dashboard(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());

        $this->getJson('/api/dashboard')->assertForbidden();
    }
}
