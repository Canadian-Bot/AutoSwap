<?php

namespace App\Notifications;

use App\Models\Message;
use App\Notifications\Concerns\EmailsInBackground;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** New chat message. In-app immediately (it used to wait for a queue worker that never ran); email in the background. */
class MessageReceived extends Notification implements ShouldQueue
{
    use EmailsInBackground;

    public function __construct(
        public Message $message
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $sender = $this->message->sender;
        $car = $this->message->car;
        $preview = Str::limit(strip_tags($this->message->body), 100);

        return (new MailMessage)
            ->subject("New message from {$sender->name} about {$car->title}")
            ->greeting("Hi {$notifiable->name},")
            ->line("You have a new message from **{$sender->name}** regarding **{$car->title}**.")
            ->line("Preview: {$preview}")
            ->action('View Conversation', $this->threadUrl())
            ->line('Thank you for using AutoSwap!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message_id' => $this->message->id,
            'car_id' => $this->message->car_id,
            'car_title' => $this->message->car->title,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender->name,
            'preview' => Str::limit(strip_tags($this->message->body), 100),
            'url' => $this->threadUrl(absolute: false),
        ];
    }

    /** The exact thread: offer threads by id; a seller's direct thread needs ?with= the buyer. */
    private function threadUrl(bool $absolute = true): string
    {
        $m = $this->message;

        if ($m->offer_id) {
            return route('cars.messages.show.offer', ['car' => $m->car, 'offer' => $m->offer_id], $absolute);
        }

        $params = ['car' => $m->car];
        if ($m->receiver_id === $m->car->user_id) {
            $params['with'] = $m->sender_id;
        }

        return route('cars.messages.show', $params, $absolute);
    }
}