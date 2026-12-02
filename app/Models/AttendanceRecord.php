<?php

namespace App\Models;

use Database\Factories\AttendanceRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    /** @use HasFactory<AttendanceRecordFactory> */
    use HasFactory;

    protected $fillable = ['employee_id', 'date', 'check_in_at', 'check_out_at'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Hours worked, rounded to 2 decimals; null while the day is still open. */
    public function getHoursWorkedAttribute(): ?float
    {
        if (! $this->check_in_at || ! $this->check_out_at) {
            return null;
        }

        return round($this->check_in_at->diffInMinutes($this->check_out_at) / 60, 2);
    }
}
