<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\AttendanceRecord;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data only. All demo accounts use the password "password"
     * and must never be used outside a local/demo environment.
     */
    public function run(): void
    {
        // --- Demo accounts -------------------------------------------------
        $admin = User::factory()->admin()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@demo.test',
            'password' => Hash::make('password'),
        ]);

        $manager = User::factory()->manager()->create([
            'name' => 'Demo Manager',
            'email' => 'manager@demo.test',
            'password' => Hash::make('password'),
        ]);

        $employeeUser = User::factory()->employee()->create([
            'name' => 'Demo Employee',
            'email' => 'employee@demo.test',
            'password' => Hash::make('password'),
        ]);

        // --- Departments ---------------------------------------------------
        $departments = collect([
            ['name' => 'Engineering', 'description' => 'Software development and infrastructure.'],
            ['name' => 'Human Resources', 'description' => 'People, hiring and workplace operations.'],
            ['name' => 'Finance', 'description' => 'Accounting, payroll and budgeting.'],
            ['name' => 'Marketing', 'description' => 'Brand, content and growth.'],
            ['name' => 'Operations', 'description' => 'Day-to-day business operations.'],
        ])->map(fn (array $data) => Department::factory()->create([
            ...$data,
            'manager_id' => $manager->id,
        ]));

        // --- Employees -----------------------------------------------------
        $people = [
            ['Layla', 'Haddad', 'Senior Software Developer'],
            ['Omar', 'Nasser', 'Software Developer'],
            ['Sara', 'Khalil', 'HR Officer'],
            ['Yusuf', 'Aziz', 'Accountant'],
            ['Maya', 'Saleh', 'Marketing Specialist'],
            ['Karim', 'Darwish', 'Operations Coordinator'],
            ['Nour', 'Barakat', 'Software Developer'],
            ['Tariq', 'Mansour', 'Senior Accountant'],
            ['Rana', 'Sabbagh', 'Support Agent'],
            ['Adam', 'Qureshi', 'Product Designer'],
            ['Hana', 'Farouk', 'Marketing Manager'],
            ['Bilal', 'Osman', 'DevOps Engineer'],
        ];

        foreach ($people as $i => [$first, $last, $position]) {
            Employee::factory()->create([
                'first_name' => $first,
                'last_name' => $last,
                'email' => strtolower("{$first}.{$last}@example.test"),
                'position' => $position,
                'department_id' => $departments[$i % $departments->count()]->id,
            ]);
        }

        // Link the demo employee account to an employee record.
        $demoEmployee = Employee::factory()->create([
            'user_id' => $employeeUser->id,
            'first_name' => 'Demo',
            'last_name' => 'Employee',
            'email' => 'employee@demo.test',
            'position' => 'Software Developer',
            'department_id' => $departments->first()->id,
        ]);

        // --- Demo leave + attendance for the demo employee ------------------
        LeaveRequest::factory()->approved()->create([
            'employee_id' => $demoEmployee->id,
            'type' => LeaveType::Annual,
            'reviewed_by' => $manager->id,
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $demoEmployee->id,
            'type' => LeaveType::Sick,
        ]);

        AttendanceRecord::factory()->create([
            'employee_id' => $demoEmployee->id,
            'date' => now()->toDateString(),
            'check_in_at' => now()->setTime(9, 2),
            'check_out_at' => null,
        ]);
    }
}
