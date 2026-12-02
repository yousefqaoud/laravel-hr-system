<?php

namespace App\Console\Commands;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonthlyAttendanceSummary extends Command
{
    protected $signature = 'attendance:monthly-summary {month? : Month in YYYY-MM format (defaults to last month)}';

    protected $description = 'Print and log a per-employee attendance summary for a month';

    public function handle(): int
    {
        $month = $this->argument('month') ?? now()->subMonth()->format('Y-m');
        [$year, $mon] = array_map('intval', explode('-', $month));

        $records = AttendanceRecord::with('employee')
            ->whereYear('date', $year)
            ->whereMonth('date', $mon)
            ->get();

        $lines = ["Attendance summary for {$month}"];

        $records->groupBy('employee_id')->each(function ($rows) use (&$lines) {
            $employee = $rows->first()->employee;
            $hours = round($rows->sum(fn (AttendanceRecord $r) => $r->hours_worked ?? 0), 2);
            $lines[] = "{$employee->full_name}: {$rows->count()} day(s) present, {$hours} hour(s) worked";
        });

        if ($records->isEmpty()) {
            $lines[] = 'No attendance records found.';
        }

        foreach ($lines as $line) {
            $this->info($line);
        }

        Log::info('Monthly attendance summary', ['month' => $month, 'lines' => $lines]);

        return self::SUCCESS;
    }
}
