<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // The application identifies the protected Super Admin by the SV Director name.
        $user = User::updateOrCreate(
            ['email' => 'admin@iipl.com'],
            [
                'name' => 'SV Director',
                'password' => Hash::make('password'),
                'role' => 'director',
                'is_active' => true,
            ]
        );

        $user->forceFill(['email_verified_at' => now()])->save();
    }
}
