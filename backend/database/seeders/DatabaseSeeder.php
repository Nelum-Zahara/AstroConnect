<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default System Administrator
        User::firstOrCreate(
            ['email' => 'admin@astroconnect.com'],
            [
                'name'      => 'AstroConnect Admin',
                'password'  => Hash::make('admin1234'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );

        // Seed Sample Astrologers
        $this->call(AstrologerSeeder::class);

        // Seed Default Settings
        $this->call(SettingSeeder::class);

        // Seed Sample Customers
        $this->call(CustomerUserSeeder::class);
    }
}
