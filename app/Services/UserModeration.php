<?php

namespace App\Services;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Admin moderation actions shared by the Users and Reports pages. */
class UserModeration
{
    public const SUSPENDED_REASON = 'Seller account suspended. Contact support.';

    /**
     * Suspend an account and take down everything of theirs buyers can see or that is waiting to go live.
     * Returns the number of listings taken down.
     */
    public function suspend(User $user, string $reason, User $admin): int
    {
        if ($user->is($admin)) {
            throw new InvalidArgumentException("You can't suspend your own account.");
        }
        if ($user->isAdmin()) {
            throw new InvalidArgumentException("Admins can't be suspended. Remove their admin access first.");
        }

        return DB::transaction(function () use ($user, $reason) {
            $user->forceFill(['suspended_at' => now(), 'suspension_reason' => trim($reason)])->save();

            return $user->cars()
                ->whereIn('status', [CarStatus::Active, CarStatus::Reserved, CarStatus::Pending])
                ->update(['status' => CarStatus::Rejected->value, 'rejection_reason' => self::SUSPENDED_REASON, 'updated_at' => now()]);
        });
    }

    /** Lift a suspension. Taken-down listings stay rejected: the seller resubmits them for review. */
    public function unsuspend(User $user): void
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
    }

    /** Take a listing down with a reason the seller sees (same effect as rejecting it on Admin › Listings). */
    public function takeDown(Car $car, string $reason): void
    {
        $car->forceFill(['status' => CarStatus::Rejected, 'rejection_reason' => trim($reason)])->save();
    }

    /** Close every open report about the same target (car or user) in one go. Returns how many were closed. */
    public function closeReports(Report $report, string $status, User $admin, ?string $note = null): int
    {
        return Report::query()->open()
            ->where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->update(['status' => $status, 'resolved_by' => $admin->id, 'resolved_at' => now(), 'admin_note' => $note ? trim($note) : null, 'updated_at' => now()]);
    }
}
