<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Carries no patient details, because the message leaves the clinic's own system. */
class VisitRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public int $visitRequestId) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Patients waiting for a call (request #{$this->visitRequestId})")
            ->greeting('Someone is waiting for a call')
            ->line('A visit request or message came in from the website. The call list shows everyone who is waiting.')
            ->action('Open requests', route('admin.requests.index'));
    }
}
