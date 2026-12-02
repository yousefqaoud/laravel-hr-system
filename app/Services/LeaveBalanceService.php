<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;

/**
 * Annual leave balance rule (documented in the README):
 * every employee has 21 calendar days of annual leave per year.
 * Only APPROVED annual requests count as used; PENDING annual
 * requests are reported separately as reserved days.
 */
class LeaveBalanceService
{
    public const ANNUAL_ALLOWANCE = 21;

    public function usedDays(int $employeeId, int $year): int
    {
        return (int) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('type', LeaveType::Annual)
            ->where('status', LeaveStatus::Approved)
            ->whereYear('start_date', $year)
            ->sum('days');
    }

    public function pendingDays(int $employeeId, int $year): int
    {
        return (int) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('type', LeaveType::Annual)
            ->where('status', LeaveStatus::Pending)
            ->whereYear('start_date', $year)
            ->sum('days');
    }

    /** @return array{year:int, allowance:int, used:int, pending:int, remaining:int} */
    public function balance(int $employeeId, int $year): array
    {
        $used = $this->usedDays($employeeId, $year);
        $pending = $this->pendingDays($employeeId, $year);

        return [
            'year' => $year,
            'allowance' => self::ANNUAL_ALLOWANCE,
            'used' => $used,
            'pending' => $pending,
            'remaining' => self::ANNUAL_ALLOWANCE - $used,
        ];
    }

    /** Whether approving this annual request would exceed the yearly allowance. */
    public function wouldExceed(LeaveRequest $request): bool
    {
        if ($request->type !== LeaveType::Annual) {
            return false;
        }

        $used = $this->usedDays($request->employee_id, (int) $request->start_date->year);

        return $used + $request->days > self::ANNUAL_ALLOWANCE;
    }
}
