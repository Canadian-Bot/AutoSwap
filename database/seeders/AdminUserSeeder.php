<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Demo administrator: admin@example.com / password. Safe to run repeatedly. */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        if (! $admin->exists) {
            $admin->fill(['name' => 'AutoSwap Admin', 'password' => Hash::make('password')]);
        }

        $admin->forceFill(['is_admin' => true, 'email_verified_at' => $admin->email_verified_at ?? now()])->save();
    }
}
