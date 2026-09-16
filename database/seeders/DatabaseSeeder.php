<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // These 4 accounts are pre-verified since they're created directly
        // by the seeder, not through the public registration form — the
        // email verification requirement only applies to real client
        // sign-ups going forward.
        User::create(['full_name' => 'Clinic Admin', 'email' => 'admin@furrhouse.com', 'password' => $password, 'role' => 'admin', 'contact_number' => '09171234567', 'email_verified_at' => now()]);
        User::create(['full_name' => 'Dr. Noah Asher', 'email' => 'vet@furrhouse.com', 'password' => $password, 'role' => 'vet', 'contact_number' => '09171234568', 'email_verified_at' => now()]);
        User::create(['full_name' => 'Front Desk Staff', 'email' => 'frontdesk@furrhouse.com', 'password' => $password, 'role' => 'frontdesk', 'contact_number' => '09171234569', 'email_verified_at' => now()]);
        User::create(['full_name' => 'Juan Dela Cruz', 'email' => 'client@furrhouse.com', 'password' => $password, 'role' => 'client', 'contact_number' => '09171234570', 'email_verified_at' => now()]);

        Inventory::create(['item_name' => 'Amoxicillin 250mg', 'category' => 'Medicine', 'quantity' => 50, 'unit' => 'bottles', 'reorder_level' => 10]);
        Inventory::create(['item_name' => 'Rabies Vaccine', 'category' => 'Vaccine', 'quantity' => 30, 'unit' => 'vials', 'reorder_level' => 15]);
        Inventory::create(['item_name' => 'Syringe 5ml', 'category' => 'Supply', 'quantity' => 200, 'unit' => 'pcs', 'reorder_level' => 50]);

        $this->command->info('Seeded 4 pre-verified test accounts. Password for all: password123');
    }
}
