<?php

namespace App\Http\Controllers\Api;

use App\Enums\LeaveStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewLeaveRequestRequest;
use App\Http\Requests\StoreLeaveRequestRequest;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestReviewed;
use App\Notifications\LeaveRequestSubmitted;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Notification;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveBalanceService $balances) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $requests = LeaveRequest::query()
            ->with('employee.department')
            ->when(! $user->hasManagementRole(),
                fn ($q) => $q->where('employee_id', $user->employee?->id ?? 0))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('department_id'), fn ($q) => $q->whereHas('employee',
                fn ($e) => $e->where('department_id', $request->integer('department_id'))))
            ->orderByDesc('start_date')
            ->paginate(min($request->integer('per_page', 15), 100));

        return LeaveRequestResource::collection($requests);
    }

    public function store(StoreLeaveRequestRequest $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return response()->json(['message' => 'Your account is not linked to an employee record.'], 422);
        }

        $data = $request->validated();
        $leave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'type' => $data['type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'days' => LeaveRequest::calendarDays(Carbon::parse($data['start_date']), Carbon::parse($data['end_date'])),
            'reason' => $data['reason'] ?? null,
            'status' => LeaveStatus::Pending,
        ]);

        $managers = User::query()->whereIn('role', UserRole::management())->get();
        Notification::send($managers, new LeaveRequestSubmitted($leave->load('employee')));

        return response()->json(['data' => new LeaveRequestResource($leave->load('employee.department'))], 201);
    }

    public function approve(ReviewLeaveRequestRequest $request, LeaveRequest $leaveRequest): JsonResponse
    {
        if (! $leaveRequest->isPending()) {
            return response()->json(['message' => 'Only pending requests can be approved.'], 422);
        }

        if ($this->balances->wouldExceed($leaveRequest)) {
            return response()->json(['message' => 'Approving this request would exceed the annual leave balance (21 days).'], 422);
        }

        return $this->review($request, $leaveRequest, LeaveStatus::Approved);
    }

    public function reject(ReviewLeaveRequestRequest $request, LeaveRequest $leaveRequest): JsonResponse
    {
        if (! $leaveRequest->isPending()) {
            return response()->json(['message' => 'Only pending requests can be rejected.'], 422);
        }

        return $this->review($request, $leaveRequest, LeaveStatus::Rejected);
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        if ($leaveRequest->employee_id !== $request->user()->employee?->id) {
            return response()->json(['message' => 'You can only cancel your own leave requests.'], 403);
        }

        if (! $leaveRequest->isPending()) {
            return response()->json(['message' => 'Only pending requests can be cancelled.'], 422);
        }

        $leaveRequest->update(['status' => LeaveStatus::Cancelled]);

        return response()->json(['data' => new LeaveRequestResource($leaveRequest->fresh()->load('employee.department'))]);
    }

    public function balance(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return response()->json(['message' => 'Your account is not linked to an employee record.'], 422);
        }

        $year = $request->integer('year', now()->year);

        return response()->json(['data' => $this->balances->balance($employee->id, $year)]);
    }

    private function review(ReviewLeaveRequestRequest $request, LeaveRequest $leaveRequest, LeaveStatus $status): JsonResponse
    {
        $leaveRequest->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $request->validated()['review_note'] ?? null,
        ]);

        $employeeUser = $leaveRequest->employee?->user;
        if ($employeeUser) {
            $employeeUser->notify(new LeaveRequestReviewed($leaveRequest));
        }

        return response()->json(['data' => new LeaveRequestResource($leaveRequest->fresh()->load('employee.department'))]);
    }
}
