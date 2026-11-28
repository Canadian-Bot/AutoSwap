<?php

namespace App\Support;

use App\Models\AdminActivity;
use Illuminate\Database\Eloquent\Model;

/** Writes the admin audit trail. Use flash() where an action already shows a success message. */
class AdminLog
{
    /** @param  array<string, mixed>  $meta */
    public static function record(string $action, ?Model $subject, string $description, array $meta = []): AdminActivity
    {
        $admin = auth()->user();

        return AdminActivity::create([
            'admin_id' => $admin?->id,
            'admin_name' => $admin?->name,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 500),
            'meta' => $meta ?: null,
        ]);
    }

    /** Record the action and show the same text to the admin as the success message. */
    public static function flash(string $action, ?Model $subject, string $message, array $meta = []): void
    {
        self::record($action, $subject, $message, $meta);
        session()->flash('status', $message);
    }
}
