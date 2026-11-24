<?php

namespace App\Mail;

use App\Models\Car;
use App\Models\CarAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CarAlertMatched extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public CarAlert $alert,
        public Car $car
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New car matching your alert: ' . $this->car->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.car-alert-matched',
            with: [
                'alert' => $this->alert,
                'car' => $this->car,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}