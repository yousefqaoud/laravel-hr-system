<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Department $department, array $overrides = []): array
    {
        return array_merge([
            'department_id' => $department->id,
            'first_name' => 'Layla',
            'last_name' => 'Haddad',
            'email' => 'layla.haddad@example.test',
            'phone' => '+970-000-0000',
            'position' => 'Software Developer',
            'hire_date' => '2023-05-01',
            'salary' => 2500,
        ], $overrides);
    }

    public function test_admin_can_create_read_update_and_delete_an_employee(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $department = Department::factory()->create();

        $id = $this->postJson('/api/employees', $this->payload($department))
            ->assertCreated()
            ->assertJsonPath('data.full_name', 'Layla Haddad')
            ->assertJsonPath('data.department.name', $department->name)
            ->json('data.id');

        $this->getJson("/api/employees/{$id}")->assertOk();

        $this->putJson("/api/employees/{$id}", $this->payload($department, [
            'position' => 'Senior Software Developer',
        ]))->assertOk()->assertJsonPath('data.position', 'Senior Software Developer');

        $this->deleteJson("/api/employees/{$id}")->assertOk();
        $this->assertDatabaseMissing('employees', ['id' => $id]);
    }

    public function test_employee_role_cannot_create_or_delete_employees(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        $department = Department::factory()->create();
        $employee = Employee::factory()->create();

        $this->postJson('/api/employees', $this->payload($department))->assertForbidden();
        $this->deleteJson("/api/employees/{$employee->id}")->assertForbidden();
    }

    public function test_employee_validation_errors_are_returned(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/employees', ['first_name' => 'Only'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['department_id', 'last_name', 'email', 'position', 'hire_date']);
    }

    public function test_employees_list_is_paginated(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        Employee::factory()->count(20)->create();

        $this->getJson('/api/employees?per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 20);
    }

    public function test_search_matches_name_and_email(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        Employee::factory()->create(['first_name' => 'Layla', 'last_name' => 'Haddad', 'email' => 'layla@example.test']);
        Employee::factory()->create(['first_name' => 'Omar', 'last_name' => 'Nasser', 'email' => 'omar@example.test']);

        $this->getJson('/api/employees?search=Layla')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.first_name', 'Layla');

        $this->getJson('/api/employees?search=omar@example')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.first_name', 'Omar');
    }

    public function test_filter_by_department(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        $a = Department::factory()->create();
        $b = Department::factory()->create();
        Employee::factory()->count(2)->create(['department_id' => $a->id]);
        Employee::factory()->count(3)->create(['department_id' => $b->id]);

        $this->getJson("/api/employees?department_id={$a->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
