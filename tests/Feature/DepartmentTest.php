<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DepartmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_read_update_and_delete_a_department(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/departments', [
            'name' => 'Engineering',
            'description' => 'Builds the product.',
        ])->assertCreated()->assertJsonPath('data.name', 'Engineering')->json('data.id');

        $this->getJson("/api/departments/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Engineering');

        $this->putJson("/api/departments/{$id}", ['name' => 'Engineering & IT'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Engineering & IT');

        $this->deleteJson("/api/departments/{$id}")->assertOk();
        $this->assertDatabaseMissing('departments', ['id' => $id]);
    }

    public function test_manager_can_create_a_department(): void
    {
        Sanctum::actingAs(User::factory()->manager()->create());

        $this->postJson('/api/departments', ['name' => 'Finance'])
            ->assertCreated();
    }

    public function test_employee_cannot_create_update_or_delete_departments(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        $department = Department::factory()->create();

        $this->postJson('/api/departments', ['name' => 'Legal'])->assertForbidden();
        $this->putJson("/api/departments/{$department->id}", ['name' => 'Legal'])->assertForbidden();
        $this->deleteJson("/api/departments/{$department->id}")->assertForbidden();
    }

    public function test_any_authenticated_user_can_list_and_view_departments(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());
        Department::factory()->count(3)->create();

        $this->getJson('/api/departments')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_department_name_must_be_unique(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Department::factory()->create(['name' => 'Finance']);

        $this->postJson('/api/departments', ['name' => 'Finance'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_department_with_employees_cannot_be_deleted(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $department = Department::factory()->create();
        Employee::factory()->create(['department_id' => $department->id]);

        $this->deleteJson("/api/departments/{$department->id}")->assertUnprocessable();
        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }
}
