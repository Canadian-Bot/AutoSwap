<?php

namespace App\Notifications\Concerns;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * In-app (database) notification is written immediately; the email copy goes through the queue so a slow or
 * failing SMTP server never slows down or breaks the action that triggered it. The queue is processed by the
 * scheduler (routes/console.php), so production only needs the standard `schedule:run` cron entry.
 *
 * Use on a notification that `implements ShouldQueue` and defines toArray() with title, message and url.
 */
trait EmailsInBackground
{
    use Queueable;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /** Only send once the surrounding DB transaction has committed (no emails about rolled-back changes). */
    public function afterCommit(): bool
    {
        return true;
    }

    /** Default email built from the in-app notification (title, message, url). Override for a custom email. */
    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($data['title'].' · '.config('app.name'))
            ->greeting('Hi '.($notifiable->name ?? 'there').',')
            ->line($data['message'])
            ->action('Open '.config('app.name'), url($data['url'] ?? '/'))
            ->line('You are getting this email because you have an '.config('app.name').' account.');
    }
}
