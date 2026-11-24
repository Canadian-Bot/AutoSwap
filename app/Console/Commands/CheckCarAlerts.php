<?php

namespace App\Console\Commands;

use App\Jobs\ProcessCarAlerts;
use App\Models\Car;
use Illuminate\Console\Command;

class CheckCarAlerts extends Command
{
    protected $signature = 'alerts:check {--car-id= : Check alerts for a specific car ID}';
    protected $description = 'Check for cars matching active alerts and send notifications';

    public function handle(): int
    {
        if ($this->option('car-id')) {
            $car = Car::find($this->option('car-id'));
            if (!$car) {
                $this->error("Car not found with ID: {$this->option('car-id')}");
                return self::FAILURE;
            }
            ProcessCarAlerts::dispatchSync($car);
            $this->info("Processed alerts for car: {$car->title}");
            return self::SUCCESS;
        }

        // Check all cars from the last 24 hours that are active
        $cars = Car::query()
            ->where('status', \App\Enums\CarStatus::Active)
            ->where('approved_at', '>=', now()->subDay())
            ->get();

        $this->info("Found {$cars->count()} cars to check for alerts.");

        foreach ($cars as $car) {
            ProcessCarAlerts::dispatchSync($car);
            $this->line("Processed: {$car->title}");
        }

        $this->info('Alert check completed.');
        return self::SUCCESS;
    }
}