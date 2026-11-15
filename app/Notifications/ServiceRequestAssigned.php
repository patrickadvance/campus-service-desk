<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a maintenance officer that a job has been assigned to them.
 */
class ServiceRequestAssigned extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Assignment $assignment) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $serviceRequest = $this->assignment->serviceRequest;

        $message = (new MailMessage)
            ->subject("Job assigned: {$serviceRequest->reference}")
            ->greeting("Hello {$notifiable->name},")
            ->line("You have been assigned to {$serviceRequest->reference}: {$serviceRequest->title}")
            ->line("Location: {$serviceRequest->location}")
            ->line("Priority: {$serviceRequest->priority->label()}");

        if ($this->assignment->notes) {
            $message->line("Notes from the administrator: {$this->assignment->notes}");
        }

        return $message->action('View job', route('service-requests.show', $serviceRequest));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $serviceRequest = $this->assignment->serviceRequest;

        return [
            'service_request_id' => $serviceRequest->id,
            'reference' => $serviceRequest->reference,
            'title' => 'New job assigned',
            'message' => "You have been assigned to {$serviceRequest->reference}: {$serviceRequest->title} ({$serviceRequest->location})",
        ];
    }
}
