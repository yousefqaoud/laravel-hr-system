<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestReviewed extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject("Your leave request was {$this->leaveRequest->status->value}")
            ->line("Your {$this->leaveRequest->type->value} leave from {$this->leaveRequest->start_date->toDateString()} to {$this->leaveRequest->end_date->toDateString()} was {$this->leaveRequest->status->value}.")
            ->when($this->leaveRequest->review_note, fn (MailMessage $m) => $m->line("Reviewer note: {$this->leaveRequest->review_note}"));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'type' => $this->leaveRequest->type->value,
            'status' => $this->leaveRequest->status->value,
        ];
    }
}
