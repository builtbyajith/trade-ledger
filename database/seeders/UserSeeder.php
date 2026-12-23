<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'owner@pvcledger.local'], [
            'name' => 'Shop Owner',
            'password' => Hash::make('owner1234'),
            'role' => 'owner',
        ]);

        User::updateOrCreate(['email' => 'staff@pvcledger.local'], [
            'name' => 'Billing Staff',
            'password' => Hash::make('staff1234'),
            'role' => 'staff',
        ]);
    }
}