<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Branch;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create the Main Branch
        $branch = Branch::create([
            'name' => 'Main Branch Nairobi',
            'code' => 'NAI-01',
            'phone' => '+254700000000',
            'email' => 'nairobi@laundry.local',
            'address' => 'Nairobi CBD',
            'is_active' => true,
        ]);

        // 2. Create the System Roles
        $superAdminRole = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $cashierRole = Role::create(['name' => 'Cashier', 'guard_name' => 'web']);
        $laundryStaffRole = Role::create(['name' => 'Laundry Staff', 'guard_name' => 'web']);

        // 3. Create the Super Admin User
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@laundry.local',
            'phone' => '+254711111111',
            'password' => Hash::make('password123'),
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        // 4. Assign the Super Admin role to this user
        $admin->assignRole($superAdminRole);
    }
}