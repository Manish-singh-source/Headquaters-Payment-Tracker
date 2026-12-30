<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // The protected Super Admin is identified by the super_admin role.
        $user = User::updateOrCreate(
            ['email' => 'admin@iipl.com'],
            [
                'name' => 'SV Director',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        $user->forceFill(['email_verified_at' => now()])->save();
    }
}
