<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        $stats = [
            'total_users'           => User::where('role', 'user')->count(),
            'total_astrologers'     => Astrologer::count(),
            'online_astrologers'    => Astrologer::where('status', 'online')->count(),
            'consultations_today'   => Consultation::whereDate('created_at', today())->count(),
            'total_consultations'   => Consultation::count(),
            'revenue_today'         => (float) Consultation::where('status', 'completed')
                                        ->whereDate('created_at', today())
                                        ->sum('total_amount'),
            'revenue_total'         => (float) Consultation::where('status', 'completed')
                                        ->sum('total_amount'),
        ];

        $recentConsultations = Consultation::with(['user', 'astrologer'])
                                ->latest()
                                ->take(8)
                                ->get();

        $topAstrologers      = Astrologer::where('is_verified', true)
                                ->orderByDesc('rating')
                                ->take(5)
                                ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentConsultations',
            'topAstrologers'
        ));
    }
}
