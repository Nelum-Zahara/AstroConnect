<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AstrologerApiController extends Controller
{
    /**
     * List all verified astrologers with filters & sorting.
     *
     * GET /api/v1/astrologers
     */
    public function index(Request $request): JsonResponse
    {
        $query = Astrologer::verified();

        // 1. Keyword search (Name, Bio)
        if ($request->filled('search')) {
            $term = $request->string('search');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('bio', 'like', "%{$term}%");
            });
        }

        // 2. Specialty filter
        if ($request->filled('specialty')) {
            $query->whereJsonContains('specialties', $request->string('specialty'));
        }

        // 3. Language filter
        if ($request->filled('language')) {
            $query->whereJsonContains('languages', $request->string('language'));
        }

        // 4. Status filter (online, busy, offline)
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        // 5. Gender filter
        if ($request->filled('gender')) {
            $query->where('gender', $request->string('gender'));
        }

        // 6. Sorting
        match ($request->query('sort_by')) {
            'rating_desc'      => $query->orderByDesc('rating'),
            'experience_desc'  => $query->orderByDesc('experience_years'),
            'price_asc'        => $query->orderBy('per_minute_chat_rate'),
            'price_desc'       => $query->orderByDesc('per_minute_chat_rate'),
            'popularity_desc'  => $query->orderByDesc('total_consultations'),
            default            => $query->orderByRaw("CASE status WHEN 'online' THEN 0 WHEN 'busy' THEN 1 ELSE 2 END")->orderByDesc('rating'),
        };

        $perPage = min((int) $request->input('per_page', 10), 50);
        $astrologers = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data'   => $astrologers->items(),
            'meta'   => [
                'current_page' => $astrologers->currentPage(),
                'last_page'    => $astrologers->lastPage(),
                'per_page'     => $astrologers->perPage(),
                'total'        => $astrologers->total(),
            ],
        ]);
    }

    /**
     * Get detailed profile of an astrologer.
     *
     * GET /api/v1/astrologers/{id}
     */
    public function show(int $id): JsonResponse
    {
        $astrologer = Astrologer::verified()->find($id);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer not found or not yet approved.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $astrologer,
        ]);
    }

    /**
     * List all available astrology specialties for UI filter pills.
     *
     * GET /api/v1/astrologers/specialties
     */
    public function specialties(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => Astrologer::availableSpecialties(),
        ]);
    }

    /**
     * List all available spoken languages.
     *
     * GET /api/v1/astrologers/languages
     */
    public function languages(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => Astrologer::availableLanguages(),
        ]);
    }

    /**
     * Get paginated customer reviews for a specific astrologer.
     *
     * GET /api/v1/astrologers/{id}/reviews
     */
    public function reviews(int $id): JsonResponse
    {
        $astrologer = Astrologer::verified()->find($id);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer not found.',
            ], 404);
        }

        $reviews = Consultation::with('user:id,name')
            ->where('astrologer_id', $astrologer->id)
            ->whereNotNull('rating')
            ->select(['id', 'user_id', 'astrologer_id', 'rating', 'review', 'created_at'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'data'   => $reviews->items(),
            'meta'   => [
                'current_page' => $reviews->currentPage(),
                'last_page'    => $reviews->lastPage(),
                'total'        => $reviews->total(),
            ],
        ]);
    }
}

