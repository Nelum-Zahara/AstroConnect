<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Show the platform settings management page.
     */
    public function index(): View
    {
        $settings = Setting::allKeyValues();

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Update the platform configuration settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // General
            'app_name'                   => ['required', 'string', 'max:100'],
            'support_email'              => ['required', 'email'],
            'support_phone'              => ['nullable', 'string', 'max:25'],
            'currency_symbol'            => ['required', 'string', 'max:5'],
            'currency_code'              => ['required', 'string', 'max:5'],
            'timezone'                   => ['required', 'string', 'max:50'],

            // Consultation & Pricing
            'platform_commission'        => ['required', 'numeric', 'min:0', 'max:100'],
            'min_wallet_recharge'        => ['required', 'numeric', 'min:1'],
            'free_first_consultation'    => ['nullable', 'boolean'],
            'free_consultation_minutes'  => ['required', 'integer', 'min:1', 'max:60'],

            // Astrologers
            'auto_approve_astrologers'   => ['nullable', 'boolean'],
            'min_experience_required'    => ['required', 'integer', 'min:0', 'max:30'],

            // System Notice
            'notice_banner'              => ['nullable', 'string', 'max:500'],
            'system_status'              => ['required', 'in:live,maintenance'],
        ]);

        // Boolean checkboxes fallback to 0 if unchecked
        $validated['free_first_consultation']  = $request->boolean('free_first_consultation') ? '1' : '0';
        $validated['auto_approve_astrologers'] = $request->boolean('auto_approve_astrologers') ? '1' : '0';

        // Map settings to groups
        $groups = [
            'app_name'                  => 'general',
            'support_email'             => 'general',
            'support_phone'             => 'general',
            'currency_symbol'           => 'general',
            'currency_code'             => 'general',
            'timezone'                  => 'general',

            'platform_commission'       => 'consultation',
            'min_wallet_recharge'       => 'consultation',
            'free_first_consultation'   => 'consultation',
            'free_consultation_minutes' => 'consultation',

            'auto_approve_astrologers'  => 'astrologers',
            'min_experience_required'   => 'astrologers',

            'notice_banner'             => 'system',
            'system_status'             => 'system',
        ];

        foreach ($validated as $key => $value) {
            $group = $groups[$key] ?? 'general';
            Setting::set($key, $value, $group);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Platform settings have been successfully updated.');
    }
}

