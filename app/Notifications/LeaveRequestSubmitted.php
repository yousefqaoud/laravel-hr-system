<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public LeaveRequest $leaveRequest) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $employee = $this->leaveRequest->employee;

        return (new MailMessage)
            ->subject('New leave request submitted')
            ->line("{$employee->full_name} submitted a {$this->leaveRequest->type->value} leave request.")
            ->line("Dates: {$this->leaveRequest->start_date->toDateString()} to {$this->leaveRequest->end_date->toDateString()} ({$this->leaveRequest->days} day(s)).")
            ->line('Please review it in the HR system.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'employee_id' => $this->leaveRequest->employee_id,
            'type' => $this->leaveRequest->type->value,
            'status' => $this->leaveRequest->status->value,
        ];
    }
}
