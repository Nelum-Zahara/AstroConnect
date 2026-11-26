<?php

namespace Database\Seeders;

use App\Models\Astrologer;
use Illuminate\Database\Seeder;

class AstrologerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $astrologers = [
            [
                'name'                 => 'Acharya Sharma',
                'email'                => 'acharya.sharma@astroconnect.com',
                'phone'                => '+91 98765 43210',
                'gender'               => 'male',
                'specialties'          => ['Vedic Astrology', 'Kundli Matching', 'Prashna Kundli'],
                'languages'            => ['Hindi', 'English', 'Sanskrit'],
                'experience_years'     => 15,
                'per_minute_chat_rate' => 35.00,
                'per_minute_call_rate' => 45.00,
                'bio'                  => 'Senior Vedic astrologer with over 15 years of experience guiding thousands of individuals in career, marriage, and financial decisions.',
                'rating'               => 4.92,
                'total_reviews'        => 342,
                'total_consultations'  => 1280,
                'is_verified'          => true,
                'status'               => 'online',
            ],
            [
                'name'                 => 'Tarot Reader Priya',
                'email'                => 'priya.tarot@astroconnect.com',
                'phone'                => '+91 98765 43211',
                'gender'               => 'female',
                'specialties'          => ['Tarot Reading', 'Numerology', 'Western Astrology'],
                'languages'            => ['English', 'Hindi', 'Punjabi'],
                'experience_years'     => 8,
                'per_minute_chat_rate' => 25.00,
                'per_minute_call_rate' => 30.00,
                'bio'                  => 'Intuitive Tarot master helping people discover clarity in relationships, soulmate connections, and life transitions.',
                'rating'               => 4.88,
                'total_reviews'        => 215,
                'total_consultations'  => 890,
                'is_verified'          => true,
                'status'               => 'online',
            ],
            [
                'name'                 => 'Pandit Rakesh Joshi',
                'email'                => 'rakesh.joshi@astroconnect.com',
                'phone'                => '+91 98765 43212',
                'gender'               => 'male',
                'specialties'          => ['Vedic Astrology', 'Vastu Shastra', 'Gemology'],
                'languages'            => ['Hindi', 'Gujarati', 'English'],
                'experience_years'     => 20,
                'per_minute_chat_rate' => 50.00,
                'per_minute_call_rate' => 60.00,
                'bio'                  => 'Celebrity Vastu consultant and gold medalist Vedic astrologer offering astrological remedies and commercial Vastu analysis.',
                'rating'               => 4.95,
                'total_reviews'        => 520,
                'total_consultations'  => 2100,
                'is_verified'          => true,
                'status'               => 'busy',
            ],
            [
                'name'                 => 'Dr. Ananya Roy',
                'email'                => 'ananya.roy@astroconnect.com',
                'phone'                => '+91 98765 43213',
                'gender'               => 'female',
                'specialties'          => ['Numerology', 'Palmistry', 'Lal Kitab'],
                'languages'            => ['Bengali', 'English', 'Hindi'],
                'experience_years'     => 10,
                'per_minute_chat_rate' => 30.00,
                'per_minute_call_rate' => 35.00,
                'bio'                  => 'Ph.D. in Vedic Studies. Expert in name correction through numerology and Lal Kitab remedies.',
                'rating'               => 4.80,
                'total_reviews'        => 140,
                'total_consultations'  => 620,
                'is_verified'          => true,
                'status'               => 'offline',
            ],
            [
                'name'                 => 'Swami Krishnan',
                'email'                => 'swami.krishnan@astroconnect.com',
                'phone'                => '+91 98765 43214',
                'gender'               => 'male',
                'specialties'          => ['Vedic Astrology', 'Palmistry', 'Kundli Matching'],
                'languages'            => ['Tamil', 'Telugu', 'English', 'Hindi'],
                'experience_years'     => 12,
                'per_minute_chat_rate' => 28.00,
                'per_minute_call_rate' => 35.00,
                'bio'                  => 'South Indian Nadi and Vedic astrology specialist focusing on accurate planetary transit timing and dosha nivaran.',
                'rating'               => 4.85,
                'total_reviews'        => 198,
                'total_consultations'  => 750,
                'is_verified'          => false, // Pending verification applicant
                'status'               => 'offline',
            ],
        ];

        foreach ($astrologers as $data) {
            Astrologer::firstOrCreate(
                ['email' => $data['email']],
                $data
            );
        }
    }
}

