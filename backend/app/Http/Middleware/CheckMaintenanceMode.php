<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Block API endpoints when platform system_status is set to maintenance.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Setting::get('system_status', 'live') === 'maintenance') {
            return response()->json([
                'status'  => 'maintenance',
                'message' => Setting::get('notice_banner', 'AstroConnect is currently undergoing scheduled maintenance. Please try again later.'),
            ], 503);
        }

        return $next($request);
    }
}
