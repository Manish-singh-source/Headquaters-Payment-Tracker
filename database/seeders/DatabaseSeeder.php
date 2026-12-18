<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);

        User::create([
            'name' => 'Director',
            'email' => 'sv@iipl.com',
            'password' => Hash::make('password'),
            'role' => 'director',
        ]);

        User::create([
            'name' => 'Ekta',
            'email' => 'ekta@iipl.com',
            'password' => Hash::make('password'),
            'role' => 'approver',
        ]);

        User::create([
            'name' => 'Accounts',
            'email' => 'accounts@iipl.com',
            'password' => Hash::make('password'),
            'role' => 'accounts',
        ]);

        // Create default bank account
        BankAccount::create([
            'name' => 'Main Operating Account',
            'bank_name' => 'HDFC Bank',
            'opening_balance' => 0,
            'opening_balance_date' => now()->startOfMonth(),
            'is_active' => true,
        ]);
    }
}
