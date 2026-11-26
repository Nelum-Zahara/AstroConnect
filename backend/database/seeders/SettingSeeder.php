<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            // General
            'app_name'                   => ['value' => 'AstroConnect', 'group' => 'general'],
            'support_email'              => ['value' => 'support@astroconnect.com', 'group' => 'general'],
            'support_phone'              => ['value' => '+91 8000 123 456', 'group' => 'general'],
            'currency_symbol'            => ['value' => '₹', 'group' => 'general'],
            'currency_code'              => ['value' => 'INR', 'group' => 'general'],
            'timezone'                   => ['value' => 'Asia/Kolkata', 'group' => 'general'],

            // Consultation & Pricing
            'platform_commission'        => ['value' => '20', 'group' => 'consultation'], // 20%
            'min_wallet_recharge'        => ['value' => '50', 'group' => 'consultation'],
            'free_first_consultation'    => ['value' => '1', 'group' => 'consultation'],
            'free_consultation_minutes'  => ['value' => '5', 'group' => 'consultation'],

            // Astrologers
            'auto_approve_astrologers'   => ['value' => '0', 'group' => 'astrologers'],
            'min_experience_required'    => ['value' => '2', 'group' => 'astrologers'],

            // System Notice
            'notice_banner'              => ['value' => 'Welcome to AstroConnect — India’s premier astrology consultation portal.', 'group' => 'system'],
            'system_status'              => ['value' => 'live', 'group' => 'system'],
        ];

        foreach ($defaults as $key => $item) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $item['value'], 'group' => $item['group']]
            );
        }
    }
}

