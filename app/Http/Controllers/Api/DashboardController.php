<?php

namespace App\Http\Controllers\Api;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $today = now()->toDateString();

        return response()->json(['data' => [
            'total_employees' => Employee::count(),
            'total_departments' => Department::count(),
            'pending_leave_requests' => LeaveRequest::where('status', LeaveStatus::Pending)->count(),
            'employees_on_leave_today' => LeaveRequest::where('status', LeaveStatus::Approved)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->distinct('employee_id')
                ->count('employee_id'),
            'attendance_today' => AttendanceRecord::whereDate('date', $today)->count(),
        ]]);
    }
}
