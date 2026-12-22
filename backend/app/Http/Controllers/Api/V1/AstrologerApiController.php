<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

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

    /**
     * Self-register a new astrologer and optionally complete ID card verification in one step.
     *
     * POST /api/v1/astrologers/register
     */
    public function register(Request $request): JsonResponse
    {
        $idTypes = array_keys(Astrologer::availableIdCardTypes());

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'email', 'unique:users,email', 'unique:astrologers,email'],
            'password'             => ['required', 'confirmed', Password::min(6)],
            'phone'                => ['nullable', 'string', 'max:20'],
            'gender'               => ['nullable', Rule::in(['male', 'female', 'other'])],
            'experience_years'     => ['nullable', 'integer', 'min:0', 'max:80'],
            'per_minute_chat_rate' => ['nullable', 'numeric', 'min:1'],
            'per_minute_call_rate' => ['nullable', 'numeric', 'min:1'],
            'specialties'          => ['nullable', 'array'],
            'languages'            => ['nullable', 'array'],
            'bio'                  => ['nullable', 'string', 'max:2000'],
            'id_card_type'         => ['nullable', 'string', Rule::in($idTypes)],
            'id_card_number'       => ['nullable', 'required_with:id_card_type', 'string', 'min:6', 'max:60'],
            'id_card_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_card_image_base64' => ['nullable', 'string'],
        ]);

        $hasIdPayload = ! empty($validated['id_card_type'])
            && ! empty($validated['id_card_number'])
            && ($request->hasFile('id_card_image') || $request->filled('id_card_image_base64'));

        if ($hasIdPayload) {
            $this->validateIdNumberFormat($validated['id_card_type'], $validated['id_card_number']);
        }

        [$user, $astrologer] = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone'    => $validated['phone'] ?? null,
                'gender'   => $validated['gender'] ?? 'male',
            ]);
            $user->forceFill([
                'role'           => 'astrologer',
                'is_active'      => true,
                'wallet_balance' => 0.00,
            ])->save();

            $astrologer = Astrologer::create([
                'user_id'              => $user->id,
                'name'                 => $validated['name'],
                'email'                => $validated['email'],
                'phone'                => $validated['phone'] ?? null,
                'gender'               => $validated['gender'] ?? 'male',
                'experience_years'     => $validated['experience_years'] ?? 1,
                'per_minute_chat_rate' => $validated['per_minute_chat_rate'] ?? 20.00,
                'per_minute_call_rate' => $validated['per_minute_call_rate'] ?? 25.00,
                'specialties'          => $validated['specialties'] ?? ['Vedic Astrology'],
                'languages'            => $validated['languages'] ?? ['English', 'Hindi'],
                'bio'                  => $validated['bio'] ?? null,
                'status'               => 'offline',
            ]);

            return [$user, $astrologer];
        });

        if ($hasIdPayload) {
            $this->storeAndVerifyIdentityCard(
                $request,
                $astrologer,
                $validated['id_card_type'],
                $validated['id_card_number']
            );
        }

        $token = $user->createToken('astroconnect-mobile')->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => $astrologer->is_verified
                ? 'Astrologer registered and self-verified via Identity Card!'
                : 'Astrologer registered. Complete Identity Card scan to verify your profile.',
            'data'    => [
                'user'         => $user->fresh(),
                'astrologer'   => $this->verificationSummary($astrologer->fresh()),
                'token'        => $token,
                'token_type'   => 'Bearer',
            ],
        ], 201);
    }

    /**
     * Self-verify an astrologer profile by scanning/uploading an Identity Card.
     *
     * POST /api/v1/astrologers/verify-identity
     */
    public function verifyIdentity(Request $request): JsonResponse
    {
        $idTypes = array_keys(Astrologer::availableIdCardTypes());

        $validated = $request->validate([
            'id_card_type'         => ['required', 'string', Rule::in($idTypes)],
            'id_card_number'       => ['required', 'string', 'min:6', 'max:60'],
            'id_card_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_card_image_base64' => ['nullable', 'string'],
        ]);

        if (! $request->hasFile('id_card_image') && ! $request->filled('id_card_image_base64')) {
            throw ValidationException::withMessages([
                'id_card_image' => ['Please scan or upload a clear Identity Card image.'],
            ]);
        }

        $this->validateIdNumberFormat($validated['id_card_type'], $validated['id_card_number']);

        $user = $request->user();
        $astrologer = Astrologer::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        if (! $astrologer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No astrologer profile found for this account.',
            ], 404);
        }

        if ($astrologer->user_id === null) {
            $astrologer->user_id = $user->id;
        }

        $this->storeAndVerifyIdentityCard(
            $request,
            $astrologer,
            $validated['id_card_type'],
            $validated['id_card_number']
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Identity card scanned and verified automatically! Your profile is now live.',
            'data'    => [
                'astrologer' => $this->verificationSummary($astrologer->fresh()),
            ],
        ]);
    }

    /**
     * Validate ID card number format per document type.
     */
    private function validateIdNumberFormat(string $type, string $number): void
    {
        $normalized = strtoupper(preg_replace('/[\s-]+/', '', $number) ?? '');

        $valid = match ($type) {
            'aadhaar' => (bool) preg_match('/^\d{12}$/', $normalized),
            'pan'     => (bool) preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $normalized),
            default   => strlen($normalized) >= 6 && (bool) preg_match('/^[A-Z0-9]+$/', $normalized),
        };

        if (! $valid) {
            $hint = match ($type) {
                'aadhaar' => 'Aadhaar number must contain 12 digits.',
                'pan'     => 'PAN number must follow format AAAAA9999A.',
                default   => 'Identity card number must be at least 6 alphanumeric characters.',
            };

            throw ValidationException::withMessages(['id_card_number' => [$hint]]);
        }
    }

    /**
     * Store scanned Identity Card image and mark astrologer self-verified.
     */
    private function storeAndVerifyIdentityCard(
        Request $request,
        Astrologer $astrologer,
        string $idType,
        string $idNumber
    ): void {
        if ($request->hasFile('id_card_image')) {
            $path = $request->file('id_card_image')->store('id_cards', 'public');
        } else {
            $raw = (string) $request->input('id_card_image_base64', '');
            if (str_contains($raw, ',')) {
                $raw = substr($raw, strpos($raw, ',') + 1);
            }
            $binary = base64_decode($raw, true);
            if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'id_card_image_base64' => ['Invalid or oversized identity card image (max 5 MB).'],
                ]);
            }

            $info = @getimagesizefromstring($binary);
            $ext = match ($info[2] ?? null) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_WEBP => 'webp',
                default        => null,
            };

            if ($ext === null) {
                throw ValidationException::withMessages([
                    'id_card_image_base64' => ['Uploaded file must be a valid JPG, PNG, or WebP image.'],
                ]);
            }

            $path = 'id_cards/astrologer_' . $astrologer->id . '_' . Str::lower(Str::random(10)) . '.' . $ext;
            Storage::disk('public')->put($path, $binary);
        }

        if ($astrologer->id_card_image && $astrologer->id_card_image !== $path) {
            Storage::disk('public')->delete($astrologer->id_card_image);
        }

        $astrologer->markVerifiedByIdCard($idType, $idNumber, $path);
    }

    /**
     * Format astrologer payload with safe masked self-verification metadata.
     *
     * @return array<string, mixed>
     */
    private function verificationSummary(Astrologer $astrologer): array
    {
        return array_merge($astrologer->toArray(), [
            'id_card_type'        => $astrologer->id_card_type,
            'masked_id_number'    => $astrologer->masked_id_number,
            'verification_method' => $astrologer->verification_method,
            'verified_at'         => $astrologer->verified_at?->toIso8601String(),
        ]);
    }
}

