<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    public function checkIn(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return response()->json(['message' => 'Your account is not linked to an employee record.'], 422);
        }

        $today = now()->toDateString();

        if (AttendanceRecord::where('employee_id', $employee->id)->whereDate('date', $today)->exists()) {
            return response()->json(['message' => 'You have already checked in today.'], 422);
        }

        $record = AttendanceRecord::create([
            'employee_id' => $employee->id,
            'date' => $today,
            'check_in_at' => now(),
        ]);

        return response()->json(['data' => new AttendanceResource($record)], 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return response()->json(['message' => 'Your account is not linked to an employee record.'], 422);
        }

        $record = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        if (! $record || ! $record->check_in_at) {
            return response()->json(['message' => 'You have not checked in today.'], 422);
        }

        if ($record->check_out_at) {
            return response()->json(['message' => 'You have already checked out today.'], 422);
        }

        $record->update(['check_out_at' => now()]);

        return response()->json(['data' => new AttendanceResource($record->fresh())]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $records = AttendanceRecord::query()
            ->with('employee.department')
            ->when(! $user->hasManagementRole(),
                fn ($q) => $q->where('employee_id', $user->employee?->id ?? 0))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('date', $request->string('date')))
            ->when($request->filled('month'), fn ($q) => $q->whereYear('date', (int) substr($request->string('month'), 0, 4))->whereMonth('date', (int) substr($request->string('month'), 5, 2)))
            ->orderByDesc('date')
            ->paginate(min($request->integer('per_page', 15), 100));

        return AttendanceResource::collection($records);
    }

    /**
     * GET /api/attendance/summary?month=YYYY-MM
     * Per-employee days present and total hours worked in the month.
     * Employees see only their own row; managers/admins see everyone.
     */
    public function summary(Request $request): JsonResponse
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $request->string('month', now()->format('Y-m'))->toString();
        [$year, $mon] = array_map('intval', explode('-', $month));

        $user = $request->user();

        $records = AttendanceRecord::query()
            ->with('employee')
            ->whereYear('date', $year)
            ->whereMonth('date', $mon)
            ->when(! $user->hasManagementRole(),
                fn ($q) => $q->where('employee_id', $user->employee?->id ?? 0))
            ->get();

        $summary = $records->groupBy('employee_id')->map(function ($rows) {
            $employee = $rows->first()->employee;

            return [
                'employee_id' => $employee->id,
                'employee_name' => $employee->full_name,
                'days_present' => $rows->count(),
                'total_hours' => round($rows->sum(fn (AttendanceRecord $r) => $r->hours_worked ?? 0), 2),
            ];
        })->values();

        return response()->json(['data' => ['month' => $month, 'employees' => $summary]]);
    }
}
