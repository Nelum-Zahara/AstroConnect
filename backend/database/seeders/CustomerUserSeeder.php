<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = [
            [
                'name'           => 'Rahul Verma',
                'email'          => 'rahul.verma@example.com',
                'phone'          => '+91 98111 22334',
                'password'       => Hash::make('password123'),
                'role'           => 'user',
                'is_active'      => true,
                'gender'         => 'male',
                'date_of_birth'  => '1995-04-12',
                'time_of_birth'  => '08:30:00',
                'place_of_birth' => 'New Delhi',
                'wallet_balance' => 450.00,
            ],
            [
                'name'           => 'Sneha Patel',
                'email'          => 'sneha.patel@example.com',
                'phone'          => '+91 98222 33445',
                'password'       => Hash::make('password123'),
                'role'           => 'user',
                'is_active'      => true,
                'gender'         => 'female',
                'date_of_birth'  => '1998-09-24',
                'time_of_birth'  => '14:15:00',
                'place_of_birth' => 'Ahmedabad, Gujarat',
                'wallet_balance' => 1250.00,
            ],
            [
                'name'           => 'Amit Kumar',
                'email'          => 'amit.kumar@example.com',
                'phone'          => '+91 98333 44556',
                'password'       => Hash::make('password123'),
                'role'           => 'user',
                'is_active'      => true,
                'gender'         => 'male',
                'date_of_birth'  => '1990-11-05',
                'time_of_birth'  => '21:45:00',
                'place_of_birth' => 'Mumbai, Maharashtra',
                'wallet_balance' => 180.00,
            ],
            [
                'name'           => 'Pooja Hegde',
                'email'          => 'pooja.hegde@example.com',
                'phone'          => '+91 98444 55667',
                'password'       => Hash::make('password123'),
                'role'           => 'user',
                'is_active'      => true,
                'gender'         => 'female',
                'date_of_birth'  => '2001-01-18',
                'time_of_birth'  => '06:10:00',
                'place_of_birth' => 'Bengaluru, Karnataka',
                'wallet_balance' => 50.00,
            ],
            [
                'name'           => 'Vikram Singh',
                'email'          => 'vikram.singh@example.com',
                'phone'          => '+91 98555 66778',
                'password'       => Hash::make('password123'),
                'role'           => 'user',
                'is_active'      => false, // Inactive user for testing filters & block/unblock
                'gender'         => 'male',
                'date_of_birth'  => '1988-06-30',
                'time_of_birth'  => '11:00:00',
                'place_of_birth' => 'Jaipur, Rajasthan',
                'wallet_balance' => 820.00,
            ],
        ];

        foreach ($customers as $data) {
            User::firstOrCreate(
                ['email' => $data['email']],
                $data
            );
        }
    }
}

