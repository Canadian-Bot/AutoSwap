<?php

namespace App\Jobs;

use App\Mail\CarAlertMatched;
use App\Models\Car;
use App\Models\CarAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ProcessCarAlerts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Car $car
    ) {}

    public function handle(): void
    {
        // Find alerts that match this car
        $alerts = CarAlert::query()
            ->where('active', true)
            ->where(function ($query) {
                $query->whereNull('last_notified_at')
                    ->orWhere('last_notified_at', '<', now()->subDay());
            })
            ->get()
            ->filter(fn ($alert) => $alert->matches($this->car));

        foreach ($alerts as $alert) {
            try {
                // Send email notification
                Mail::to($alert->email)->send(new CarAlertMatched($alert, $this->car));

                // Update last_notified_at to prevent spam
                $alert->update(['last_notified_at' => now()]);

                Log::info('Car alert email sent', [
                    'alert_id' => $alert->id,
                    'car_id' => $this->car->id,
                    'email' => $alert->email,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to send car alert email', [
                    'alert_id' => $alert->id,
                    'car_id' => $this->car->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}