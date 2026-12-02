<?php

namespace Tests\Feature;

use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestReviewed;
use App\Notifications\LeaveRequestSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $employeeUser;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->employeeUser = User::factory()->employee()->create();
        $this->employee = Employee::factory()->create(['user_id' => $this->employeeUser->id]);
    }

    public function test_employee_can_create_a_leave_request_and_managers_are_notified(): void
    {
        $manager = User::factory()->manager()->create();
        Sanctum::actingAs($this->employeeUser);

        $this->postJson('/api/leave-requests', [
            'type' => 'annual',
            'start_date' => '2027-01-05',
            'end_date' => '2027-01-07',
            'reason' => 'Family trip',
        ])->assertCreated()
            ->assertJsonPath('data.days', 3)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.employee_id', $this->employee->id);

        Notification::assertSentTo($manager, LeaveRequestSubmitted::class);
    }

    public function test_manager_can_approve_a_request_and_employee_is_notified(): void
    {
        $manager = User::factory()->manager()->create();
        $leave = LeaveRequest::factory()->create(['employee_id' => $this->employee->id]);

        Sanctum::actingAs($manager);
        $this->postJson("/api/leave-requests/{$leave->id}/approve", ['review_note' => 'Enjoy'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.reviewed_by', $manager->id);

        Notification::assertSentTo($this->employeeUser, LeaveRequestReviewed::class);
    }

    public function test_manager_can_reject_a_request_with_a_note(): void
    {
        Sanctum::actingAs(User::factory()->manager()->create());
        $leave = LeaveRequest::factory()->create(['employee_id' => $this->employee->id]);

        $this->postJson("/api/leave-requests/{$leave->id}/reject", ['review_note' => 'Peak period'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.review_note', 'Peak period');
    }

    public function test_employee_can_cancel_own_pending_request(): void
    {
        $leave = LeaveRequest::factory()->create(['employee_id' => $this->employee->id]);
        Sanctum::actingAs($this->employeeUser);

        $this->postJson("/api/leave-requests/{$leave->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_employee_cannot_approve_or_reject_requests(): void
    {
        $leave = LeaveRequest::factory()->create(['employee_id' => $this->employee->id]);
        Sanctum::actingAs($this->employeeUser);

        $this->postJson("/api/leave-requests/{$leave->id}/approve")->assertForbidden();
        $this->postJson("/api/leave-requests/{$leave->id}/reject")->assertForbidden();
    }

    public function test_employee_sees_only_own_requests(): void
    {
        LeaveRequest::factory()->count(2)->create(['employee_id' => $this->employee->id]);
        LeaveRequest::factory()->count(3)->create();
        Sanctum::actingAs($this->employeeUser);

        $this->getJson('/api/leave-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_manager_can_filter_all_requests_by_status(): void
    {
        LeaveRequest::factory()->approved()->count(2)->create();
        LeaveRequest::factory()->count(1)->create();
        Sanctum::actingAs(User::factory()->manager()->create());

        $this->getJson('/api/leave-requests?status=approved')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_approval_that_exceeds_annual_balance_is_rejected(): void
    {
        // 19 approved annual days already used in 2027.
        LeaveRequest::factory()->approved()->days(19)->create([
            'employee_id' => $this->employee->id,
            'start_date' => '2027-02-01',
        ]);
        // New pending request for 5 more days would take the total to 24 > 21.
        $leave = LeaveRequest::factory()->days(5)->create([
            'employee_id' => $this->employee->id,
            'start_date' => '2027-03-01',
        ]);

        Sanctum::actingAs(User::factory()->manager()->create());
        $this->postJson("/api/leave-requests/{$leave->id}/approve")
            ->assertStatus(422);

        $this->assertSame(LeaveStatus::Pending, $leave->fresh()->status);
    }

    public function test_leave_balance_endpoint_reports_used_pending_remaining(): void
    {
        LeaveRequest::factory()->approved()->days(6)->create([
            'employee_id' => $this->employee->id, 'start_date' => '2027-01-04',
        ]);
        LeaveRequest::factory()->days(4)->create([
            'employee_id' => $this->employee->id, 'start_date' => '2027-05-03',
        ]);
        Sanctum::actingAs($this->employeeUser);

        $this->getJson('/api/leave-balance?year=2027')
            ->assertOk()
            ->assertJsonPath('data.allowance', 21)
            ->assertJsonPath('data.used', 6)
            ->assertJsonPath('data.pending', 4)
            ->assertJsonPath('data.remaining', 15);
    }

    public function test_cannot_review_a_non_pending_request(): void
    {
        $leave = LeaveRequest::factory()->approved()->create(['employee_id' => $this->employee->id]);
        Sanctum::actingAs(User::factory()->manager()->create());

        $this->postJson("/api/leave-requests/{$leave->id}/approve")->assertStatus(422);
    }
}
