<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsultationApiController extends Controller
{
    /**
     * List authenticated user's consultation sessions.
     *
     * GET /api/v1/consultations
     */
    public function index(Request $request): JsonResponse
    {
        $consultations = Consultation::with('astrologer:id,name,avatar,rating,specialties')
            ->where('user_id', $request->user()->id)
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

    /**
     * Initiate a new consultation session (Chat or Call).
     *
     * POST /api/v1/consultations/initiate
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'astrologer_id' => ['required', 'exists:astrologers,id'],
            'type'          => ['required', 'in:chat,call,video'],
        ]);

        $user = $request->user();
        $astrologer = Astrologer::verified()->find($validated['astrologer_id']);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer is currently unavailable.',
            ], 404);
        }

        if ($astrologer->status === 'busy') {
            return response()->json([
                'status'  => 'error',
                'message' => "Astrologer {$astrologer->name} is currently on another session. Please try in a few minutes.",
            ], 409);
        }

        // Determine rate per minute based on consultation type
        $rate = match ($validated['type']) {
            'call'  => (float) $astrologer->per_minute_call_rate,
            'video' => (float) ($astrologer->per_minute_call_rate * 1.5),
            default => (float) $astrologer->per_minute_chat_rate,
        };

        // Minimum required balance to start: 5 minutes worth
        $minRequiredBalance = $rate * 5;

        if ($user->wallet_balance < $minRequiredBalance) {
            return response()->json([
                'status'           => 'insufficient_balance',
                'message'          => "Minimum wallet balance of ₹{$minRequiredBalance} is required for a 5-minute session with {$astrologer->name}.",
                'current_balance'  => (float) $user->wallet_balance,
                'required_balance' => $minRequiredBalance,
            ], 402);
        }

        // Create consultation & mark astrologer as busy inside a locked transaction
        $consultation = DB::transaction(function () use ($user, $validated, $rate, $minRequiredBalance) {
            $lockedAstrologer = Astrologer::whereKey($validated['astrologer_id'])->lockForUpdate()->firstOrFail();

            if ($lockedAstrologer->status === 'busy') {
                abort(409, "Astrologer {$lockedAstrologer->name} is currently on another session. Please try in a few minutes.");
            }

            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ((float) $lockedUser->wallet_balance < $minRequiredBalance) {
                abort(402, "Minimum wallet balance of ₹{$minRequiredBalance} is required for a 5-minute session.");
            }

            $lockedAstrologer->update(['status' => 'busy']);

            return Consultation::create([
                'user_id'          => $lockedUser->id,
                'astrologer_id'    => $lockedAstrologer->id,
                'type'             => $validated['type'],
                'status'           => 'ongoing',
                'per_minute_rate'  => $rate,
                'started_at'       => Carbon::now(),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => "Consultation session started with {$astrologer->name}.",
            'data'    => [
                'consultation' => $consultation->load('astrologer:id,name,avatar,rating,per_minute_chat_rate,per_minute_call_rate'),
            ],
        ], 201);
    }

    /**
     * Get specific consultation details.
     *
     * GET /api/v1/consultations/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $consultation = Consultation::with('astrologer:id,name,avatar,rating,specialties')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (! $consultation) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Consultation not found.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $consultation,
        ]);
    }

    /**
     * End ongoing consultation session & settle charges.
     *
     * POST /api/v1/consultations/{id}/end
     */
    public function end(Request $request, int $id): JsonResponse
    {
        $consultation = Consultation::where('user_id', $request->user()->id)->find($id);

        if (! $consultation) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Consultation session not found.',
            ], 404);
        }

        if ($consultation->status !== 'ongoing') {
            return response()->json([
                'status'  => 'error',
                'message' => "This session is already {$consultation->status}.",
            ], 400);
        }

        $user       = $request->user();
        $astrologer = Astrologer::find($consultation->astrologer_id);
        $endedAt    = Carbon::now();
        $startedAt  = $consultation->started_at ?? $endedAt->copy()->subMinute();

        // Calculate billable minutes (minimum 1 min, rounded up)
        $diffSeconds     = max(1, $endedAt->diffInSeconds($startedAt));
        $durationMinutes = (int) max(1, ceil($diffSeconds / 60));
        $totalAmount     = (float) ($durationMinutes * $consultation->per_minute_rate);

        DB::transaction(function () use ($user, $consultation, $durationMinutes, $totalAmount, $endedAt) {
            $lockedConsultation = Consultation::whereKey($consultation->id)->lockForUpdate()->firstOrFail();
            $lockedUser         = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedAstrologer   = Astrologer::whereKey($consultation->astrologer_id)->lockForUpdate()->first();

            // Settle wallet (decrement balance directly to prevent silent no-op)
            $lockedUser->decrement('wallet_balance', $totalAmount);
            $lockedUser->refresh();

            // Settle transaction record
            Transaction::create([
                'user_id'       => $lockedUser->id,
                'type'          => 'debit',
                'amount'        => $totalAmount,
                'balance_after' => $lockedUser->wallet_balance,
                'description'   => "Consultation ({$lockedConsultation->type}) with " . ($lockedAstrologer?->name ?? 'Astrologer') . " for {$durationMinutes} min",
                'reference_id'  => 'CNS_' . strtoupper(Str::random(10)),
                'status'        => 'completed',
            ]);

            // Complete consultation
            $lockedConsultation->update([
                'status'           => 'completed',
                'duration_minutes' => $durationMinutes,
                'total_amount'     => $totalAmount,
                'ended_at'         => $endedAt,
            ]);

            // Release astrologer
            if ($lockedAstrologer) {
                $lockedAstrologer->update(['status' => 'online']);
                $lockedAstrologer->increment('total_consultations');
            }
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Consultation session completed and billed successfully.',
            'data'    => [
                'consultation'     => $consultation->fresh()->load('astrologer:id,name,avatar'),
                'duration_minutes' => $durationMinutes,
                'total_billed'     => $totalAmount,
                'wallet_balance'   => (float) $user->wallet_balance,
            ],
        ]);
    }

    /**
     * Submit star rating & review for a completed consultation.
     *
     * POST /api/v1/consultations/{id}/rate
     */
    public function rate(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);

        $consultation = Consultation::where('user_id', $request->user()->id)->find($id);

        if (! $consultation || $consultation->status !== 'completed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Only completed consultations can be rated.',
            ], 400);
        }

        $consultation->update([
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        // Recalculate astrologer's average rating
        $astrologer = Astrologer::find($consultation->astrologer_id);
        if ($astrologer) {
            $avgRating = Consultation::where('astrologer_id', $astrologer->id)
                ->whereNotNull('rating')
                ->avg('rating');

            $reviewCount = Consultation::where('astrologer_id', $astrologer->id)
                ->whereNotNull('rating')
                ->count();

            $astrologer->update([
                'rating'        => round($avgRating, 2),
                'total_reviews' => $reviewCount,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Thank you for your rating!',
            'data'    => [
                'consultation' => $consultation->fresh(),
            ],
        ]);
    }

    /**
     * Get chat messages for a consultation session.
     *
     * GET /api/v1/consultations/{id}/messages
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        $consultation = Consultation::where('user_id', $request->user()->id)->find($id);

        if (! $consultation) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Consultation not found.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $consultation->messages()->get(),
        ]);
    }

    /**
     * Send a chat message inside an ongoing consultation session.
     *
     * POST /api/v1/consultations/{id}/messages
     */
    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $consultation = Consultation::where('user_id', $request->user()->id)->find($id);

        if (! $consultation) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Consultation not found.',
            ], 404);
        }

        if ($consultation->status !== 'ongoing') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot send messages to a closed consultation.',
            ], 400);
        }

        $msg = ConsultationMessage::create([
            'consultation_id' => $consultation->id,
            'sender_id'       => $request->user()->id,
            'sender_type'     => 'user',
            'message'         => $validated['message'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Message sent.',
            'data'    => $msg,
        ], 201);
    }
}

