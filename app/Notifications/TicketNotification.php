<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification type for every ticket event (new ticket, assignment, status change, reply).
 * Delivered in-app (database) and by email.
 */
class TicketNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Ticket $ticket,
        public string $title,
        public string $message,
        public string $event = 'status',
    ) {}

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
            ->subject("[{$this->ticket->ticket_number}] {$this->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message)
            ->line("**Subject:** {$this->ticket->subject}")
            ->line("**Status:** {$this->ticket->status->label()} · **Priority:** {$this->ticket->priority->label()}")
            ->action('View ticket', route('tickets.show', $this->ticket));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{event: string, priority: string, ticket_id: int, ticket_number: string|null, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'priority' => $this->ticket->priority->value,
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
