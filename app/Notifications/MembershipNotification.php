<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Membership updates for patients: stored in the database (shown on
 * /pasien/membership) and sent by email. Wording never mentions payment.
 */
class MembershipNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $event,
        public string $title,
        public string $message,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.' — GROWTHEDUH')
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->message)
            ->action('Lihat membership', route('patient.membership.index'))
            ->salutation('Salam hangat, Tim GROWTHEDUH');
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'title' => $this->title, 'message' => $this->message];
    }
}
