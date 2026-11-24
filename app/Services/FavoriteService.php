<?php

namespace App\Services;

use App\Models\Car;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Saving and unsaving cars ("Saved cars"). */
class FavoriteService
{
    public function __construct(private CarStats $stats) {}

    public function isSaved(User $user, Car $car): bool
    {
        return Favorite::query()->where('user_id', $user->id)->where('car_id', $car->id)->exists();
    }

    /**
     * Save the car when $save is true, remove it when false, or flip the current state when null.
     * Saving is checked with CarPolicy::favorite (not your own car, only live cars); removing is always allowed.
     *
     * @return bool whether the car is saved afterwards
     */
    public function set(User $user, Car $car, ?bool $save = null): bool
    {
        $existing = Favorite::query()->where('user_id', $user->id)->where('car_id', $car->id)->first();
        $save ??= $existing === null;

        if (! $save) {
            $existing?->delete();

            return false;
        }

        if ($existing) {
            return true;
        }

        Gate::forUser($user)->authorize('favorite', $car);

        try {
            DB::transaction(function () use ($user, $car) {
                $favorite = new Favorite;
                $favorite->user_id = $user->id;
                $favorite->car_id = $car->id;
                $favorite->price_at_save = $car->price;
                $favorite->save();

                $this->stats->recordSave($car);
            });
        } catch (UniqueConstraintViolationException) {
            // A double click raced us: it is saved either way, and the save was counted once.
        }

        return true;
    }

    public function count(User $user): int
    {
        return Favorite::query()->where('user_id', $user->id)->count();
    }
}
