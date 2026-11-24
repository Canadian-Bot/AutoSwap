<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Message $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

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
            ->action('View Conversation', url(route('cars.messages.show', $car)))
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
            'url' => route('cars.messages.show', $this->message->car),
        ];
    }
}