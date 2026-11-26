<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class BannerApiController extends Controller
{
    /**
     * Get platform announcement banners & system status for the mobile app home screen.
     *
     * GET /api/v1/banners
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => [
                'app_name'                => Setting::get('app_name', 'AstroConnect'),
                'notice_banner'           => Setting::get('notice_banner', 'Welcome to AstroConnect!'),
                'system_status'           => Setting::get('system_status', 'live'),
                'free_first_consultation' => (bool) Setting::get('free_first_consultation', 1),
                'free_minutes'            => (int) Setting::get('free_consultation_minutes', 5),
                'currency_symbol'         => Setting::get('currency_symbol', '₹'),
                'currency_code'           => Setting::get('currency_code', 'INR'),
            ],
        ]);
    }
}

