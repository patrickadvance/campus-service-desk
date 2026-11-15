<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells administrators that a new request is waiting to be assigned.
 */
class ServiceRequestSubmitted extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public ServiceRequest $serviceRequest) {}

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
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New service request {$this->serviceRequest->reference}")
            ->greeting('A new service request needs attention')
            ->line("{$this->serviceRequest->requester->name} reported: {$this->serviceRequest->title}")
            ->line("Category: {$this->serviceRequest->category->name}")
            ->line("Location: {$this->serviceRequest->location}")
            ->line("Priority: {$this->serviceRequest->priority->label()}")
            ->action('Review and assign', route('service-requests.show', $this->serviceRequest));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'service_request_id' => $this->serviceRequest->id,
            'reference' => $this->serviceRequest->reference,
            'title' => 'New service request',
            'message' => "{$this->serviceRequest->requester->name} submitted {$this->serviceRequest->reference}: {$this->serviceRequest->title}",
        ];
    }
}
