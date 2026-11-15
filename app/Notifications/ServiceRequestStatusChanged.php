<?php

namespace App\Notifications;

use App\Models\StatusUpdate;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a requester that the status of their request has changed.
 */
class ServiceRequestStatusChanged extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public StatusUpdate $statusUpdate) {}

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
        $serviceRequest = $this->statusUpdate->serviceRequest;

        $message = (new MailMessage)
            ->subject("{$serviceRequest->reference} is now {$this->statusUpdate->to_status->label()}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The status of your request \"{$serviceRequest->title}\" changed to {$this->statusUpdate->to_status->label()}.");

        if ($this->statusUpdate->comment) {
            $message->line("Comment: {$this->statusUpdate->comment}");
        }

        return $message->action('Track your request', route('service-requests.show', $serviceRequest));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $serviceRequest = $this->statusUpdate->serviceRequest;

        return [
            'service_request_id' => $serviceRequest->id,
            'reference' => $serviceRequest->reference,
            'title' => "Request {$this->statusUpdate->to_status->label()}",
            'message' => "{$serviceRequest->reference} ({$serviceRequest->title}) is now {$this->statusUpdate->to_status->label()}.",
        ];
    }
}
