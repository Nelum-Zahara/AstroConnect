<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AstrologerPanelApiController extends Controller
{
    /**
     * Get the authenticated astrologer's profile and earnings summary.
     *
     * GET /api/v1/astrologer/profile
     */
    public function profile(Request $request): JsonResponse
    {
        $astrologer = $this->resolveAstrologer($request);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer profile not found for this account.',
            ], 403);
        }

        $totalEarnings = (float) Consultation::where('astrologer_id', $astrologer->id)
            ->where('status', 'completed')
            ->sum('astrologer_earning');

        $ongoingCount = Consultation::where('astrologer_id', $astrologer->id)
            ->where('status', 'ongoing')
            ->count();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'astrologer'       => $astrologer,
                'total_earnings'   => $totalEarnings,
                'ongoing_sessions' => $ongoingCount,
            ],
        ]);
    }

    /**
     * Toggle the authenticated astrologer's availability status (online/offline).
     *
     * PATCH /api/v1/astrologer/status
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $astrologer = $this->resolveAstrologer($request);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer profile not found for this account.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['online', 'offline'])],
        ]);

        if (Consultation::where('astrologer_id', $astrologer->id)->where('status', 'ongoing')->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot change availability status while a consultation is ongoing.',
            ], 409);
        }

        $astrologer->update(['status' => $validated['status']]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Availability status updated.',
            'data'    => [
                'astrologer' => $astrologer->fresh(),
            ],
        ]);
    }

    /**
     * List consultations assigned to the authenticated astrologer.
     *
     * GET /api/v1/astrologer/consultations
     */
    public function consultations(Request $request): JsonResponse
    {
        $astrologer = $this->resolveAstrologer($request);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer profile not found for this account.',
            ], 403);
        }

        $consultations = Consultation::with('user:id,name,gender,date_of_birth,time_of_birth,place_of_birth')
            ->where('astrologer_id', $astrologer->id)
            ->latest()
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'data'   => $consultations->items(),
            'meta'   => [
                'current_page' => $consultations->currentPage(),
                'last_page'    => $consultations->lastPage(),
                'total'        => $consultations->total(),
            ],
        ]);
    }

    private function resolveAstrologer(Request $request): ?Astrologer
    {
        $user = $request->user();

        if (! $user || ! $user->isAstrologer()) {
            return null;
        }

        return Astrologer::where('user_id', $user->id)->first();
    }
}
