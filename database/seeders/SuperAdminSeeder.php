<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        User::updateOrCreate(
            ['email' => 'josephogachi223@gmail.com'], // Your developer email
            [
                'name' => 'Joseph Ogachi',
                'phone' => '0700000000', // Added to satisfy the database requirement
                'password' => Hash::make('DeveloperMasterKey2026!'), 
                'role' => 'super_admin',
                'branch_id' => null, // Super admin operates above all branches
            ]
        );
    }
}