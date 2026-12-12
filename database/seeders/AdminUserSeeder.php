<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo super administrator: admin@example.com / password. Safe to run repeatedly.
 * Super admin so the demo can manage other admins and the live chat widget.
 * On a real server use: php artisan autoswap:super-admin you@example.com
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        if (! $admin->exists) {
            $admin->fill(['name' => 'AutoSwap Admin', 'password' => Hash::make('password')]);
        }

        $admin->forceFill([
            'is_admin' => true,
            'role' => User::ROLE_SUPER_ADMIN,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
