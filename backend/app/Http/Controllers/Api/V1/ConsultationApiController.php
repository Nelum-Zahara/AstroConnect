<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\Setting;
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
     * Initiate a new consultation session (Chat, Call, or Video).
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

        if (Consultation::where('user_id', $user->id)->where('status', 'ongoing')->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You already have an ongoing consultation session. Please end it before starting a new one.',
            ], 409);
        }

        $astrologer = Astrologer::verified()->find($validated['astrologer_id']);

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Astrologer is currently unavailable.',
            ], 404);
        }

        if ($astrologer->status !== 'online') {
            $message = $astrologer->status === 'busy'
                ? "Astrologer {$astrologer->name} is currently on another session. Please try in a few minutes."
                : "Astrologer {$astrologer->name} is currently offline. Please choose an online astrologer.";

            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], 409);
        }

        // Determine rate per minute based on consultation type
        $rate = match ($validated['type']) {
            'call'  => (float) $astrologer->per_minute_call_rate,
            'video' => (float) ($astrologer->per_minute_call_rate * 1.5),
            default => (float) $astrologer->per_minute_chat_rate,
        };

        $isFreeFirstEligible = $this->isFreeFirstEligible($user->id);
        $minRequiredBalance  = $isFreeFirstEligible ? 0.0 : round($rate * 5, 2);

        if ((float) $user->wallet_balance < $minRequiredBalance) {
            return response()->json([
                'status'           => 'insufficient_balance',
                'message'          => "Minimum wallet balance of ₹{$minRequiredBalance} is required for a 5-minute session with {$astrologer->name}.",
                'current_balance'  => (float) $user->wallet_balance,
                'required_balance' => $minRequiredBalance,
            ], 402);
        }

        // Create consultation & mark astrologer as busy inside a locked transaction
        $consultation = DB::transaction(function () use ($user, $validated, $rate, $minRequiredBalance) {
            $lockedAstrologer = Astrologer::verified()->whereKey($validated['astrologer_id'])->lockForUpdate()->firstOrFail();

            if ($lockedAstrologer->status !== 'online') {
                $message = $lockedAstrologer->status === 'busy'
                    ? "Astrologer {$lockedAstrologer->name} is currently on another session. Please try in a few minutes."
                    : "Astrologer {$lockedAstrologer->name} is currently offline. Please choose an online astrologer.";
                abort(409, $message);
            }

            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (Consultation::where('user_id', $lockedUser->id)->where('status', 'ongoing')->exists()) {
                abort(409, 'You already have an ongoing consultation session.');
            }

            if ((float) $lockedUser->wallet_balance < $minRequiredBalance) {
                abort(402, "Minimum wallet balance of ₹{$minRequiredBalance} is required for a 5-minute session.");
            }

            $lockedAstrologer->update(['status' => 'busy']);

            return Consultation::create([
                'user_id'         => $lockedUser->id,
                'astrologer_id'   => $lockedAstrologer->id,
                'type'            => $validated['type'],
                'status'          => 'ongoing',
                'per_minute_rate' => $rate,
                'started_at'      => Carbon::now(),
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
        $consultation = $this->findAuthorizedConsultation($request->user(), $id, ['astrologer:id,user_id,name,avatar,rating,specialties']);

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
        $consultation = $this->findAuthorizedConsultation($request->user(), $id, ['astrologer:id,user_id,name']);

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

        $endedAt   = Carbon::now();
        $startedAt = $consultation->started_at ?? $endedAt->copy()->subMinute();

        // Calculate billable minutes (minimum 1 min, rounded up; abs avoids signed Carbon 3 diff)
        $diffSeconds     = max(1, (int) abs($endedAt->diffInSeconds($startedAt)));
        $durationMinutes = (int) max(1, ceil($diffSeconds / 60));

        $result = DB::transaction(function () use ($consultation, $durationMinutes, $endedAt) {
            $lockedConsultation = Consultation::whereKey($consultation->id)->lockForUpdate()->firstOrFail();

            if ($lockedConsultation->status !== 'ongoing') {
                abort(400, "This session is already {$lockedConsultation->status}.");
            }

            $lockedUser       = User::whereKey($lockedConsultation->user_id)->lockForUpdate()->firstOrFail();
            $lockedAstrologer = Astrologer::withTrashed()->whereKey($lockedConsultation->astrologer_id)->lockForUpdate()->first();

            $freeMinutes = 0;
            if ($this->isFreeFirstConsultation($lockedConsultation)) {
                $configuredFree = max(0, (int) Setting::get('free_consultation_minutes', 5));
                $freeMinutes    = min($durationMinutes, $configuredFree);
            }

            $billableMinutes = max(0, $durationMinutes - $freeMinutes);
            $rawAmount       = round($billableMinutes * (float) $lockedConsultation->per_minute_rate, 2);

            // Never push wallet balance negative
            $totalAmount = min($rawAmount, max(0.0, (float) $lockedUser->wallet_balance));

            $commissionPercent  = max(0.0, min(100.0, (float) Setting::get('platform_commission', 20)));
            $platformCommission = round($totalAmount * ($commissionPercent / 100), 2);
            $astrologerEarning  = round($totalAmount - $platformCommission, 2);

            if ($totalAmount > 0) {
                $lockedUser->decrement('wallet_balance', $totalAmount);
                $lockedUser->refresh();

                Transaction::create([
                    'user_id'       => $lockedUser->id,
                    'type'          => 'debit',
                    'amount'        => $totalAmount,
                    'balance_after' => $lockedUser->wallet_balance,
                    'description'   => "Consultation ({$lockedConsultation->type}) with " . ($lockedAstrologer?->name ?? 'Astrologer') . " for {$durationMinutes} min",
                    'reference_id'  => 'CNS_' . strtoupper(Str::random(10)),
                    'status'        => 'completed',
                ]);
            }

            $lockedConsultation->update([
                'status'               => 'completed',
                'duration_minutes'     => $durationMinutes,
                'free_minutes_applied' => $freeMinutes,
                'total_amount'         => $totalAmount,
                'platform_commission'  => $platformCommission,
                'astrologer_earning'   => $astrologerEarning,
                'ended_at'             => $endedAt,
            ]);

            if ($lockedAstrologer) {
                $lockedAstrologer->update(['status' => 'online']);
                $lockedAstrologer->increment('total_consultations');
            }

            return [
                'consultation'   => $lockedConsultation->fresh()->load('astrologer:id,name,avatar'),
                'total_billed'   => $totalAmount,
                'wallet_balance' => (float) $lockedUser->wallet_balance,
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Consultation session completed and billed successfully.',
            'data'    => [
                'consultation'     => $result['consultation'],
                'duration_minutes' => $durationMinutes,
                'total_billed'     => $result['total_billed'],
                'wallet_balance'   => $result['wallet_balance'],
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

        if ($consultation->rating !== null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You have already rated this consultation.',
            ], 409);
        }

        $consultation->update([
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        // Recalculate astrologer's average rating
        $astrologer = Astrologer::withTrashed()->find($consultation->astrologer_id);
        if ($astrologer) {
            $avgRating = Consultation::where('astrologer_id', $astrologer->id)
                ->whereNotNull('rating')
                ->avg('rating');

            $reviewCount = Consultation::where('astrologer_id', $astrologer->id)
                ->whereNotNull('rating')
                ->count();

            $astrologer->update([
                'rating'        => round((float) $avgRating, 2),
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
        $consultation = $this->findAuthorizedConsultation($request->user(), $id);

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

        $user         = $request->user();
        $consultation = $this->findAuthorizedConsultation($user, $id, ['astrologer:id,user_id']);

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

        $isAstrologerSender = $consultation->astrologer && (int) $consultation->astrologer->user_id === (int) $user->id;

        $msg = ConsultationMessage::create([
            'consultation_id' => $consultation->id,
            'sender_id'       => $user->id,
            'sender_type'     => $isAstrologerSender ? 'astrologer' : 'user',
            'message'         => $validated['message'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Message sent.',
            'data'    => $msg,
        ], 201);
    }

    /**
     * Find a consultation belonging to either the customer or the linked astrologer user.
     */
    private function findAuthorizedConsultation(User $user, int $id, array $with = []): ?Consultation
    {
        return Consultation::with($with)
            ->whereKey($id)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereHas('astrologer', fn ($q) => $q->where('user_id', $user->id));
            })
            ->first();
    }

    /**
     * Check if a user qualifies for a free first consultation before starting.
     */
    private function isFreeFirstEligible(int $userId): bool
    {
        if (! $this->freeFirstConfigEnabled()) {
            return false;
        }

        return Consultation::where('user_id', $userId)
            ->where('status', '!=', 'cancelled')
            ->doesntExist();
    }

    /**
     * Check if the given consultation is the user's eligible free first consultation.
     */
    private function isFreeFirstConsultation(Consultation $consultation): bool
    {
        if (! $this->freeFirstConfigEnabled()) {
            return false;
        }

        return Consultation::where('user_id', $consultation->user_id)
            ->where('status', '!=', 'cancelled')
            ->where('id', '<', $consultation->id)
            ->doesntExist();
    }

    private function freeFirstConfigEnabled(): bool
    {
        return Setting::get('free_first_consultation', '0') === '1'
            && (int) Setting::get('free_consultation_minutes', 0) > 0;
    }
}
