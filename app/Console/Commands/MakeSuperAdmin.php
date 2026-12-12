<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Promote an existing account to super admin (can manage other admins and the live chat widget).
 * Needed once on a fresh server, since super admins can only be created by another super admin in the UI.
 */
class MakeSuperAdmin extends Command
{
    protected $signature = 'autoswap:super-admin {email : Email of an existing account}';

    protected $description = 'Make an existing user a super admin';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account with that email. Register it on the site first.');

            return self::FAILURE;
        }

        $user->forceFill([
            'is_admin' => true,
            'role' => User::ROLE_SUPER_ADMIN,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info("{$user->name} <{$user->email}> is now a super admin.");

        return self::SUCCESS;
    }
}
