<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user (Customer).
     *
     * POST /api/v1/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email'],
            'password'       => ['required', 'confirmed', Password::min(6)],
            'phone'          => ['nullable', 'string', 'max:20'],
            'gender'         => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth'  => ['nullable', 'date'],
            'time_of_birth'  => ['nullable', 'date_format:H:i,H:i:s'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([
            'name'           => $validated['name'],
            'email'          => $validated['email'],
            'password'       => Hash::make($validated['password']),
            'phone'          => $validated['phone'] ?? null,
            'role'           => 'user',
            'is_active'      => true,
            'gender'         => $validated['gender'] ?? 'male',
            'date_of_birth'  => $validated['date_of_birth'] ?? null,
            'time_of_birth'  => $validated['time_of_birth'] ?? null,
            'place_of_birth' => $validated['place_of_birth'] ?? null,
            'wallet_balance' => 0.00,
        ]);

        $token = $user->createToken('astroconnect-mobile')->plainTextToken;

        return response()->json([
            'status'     => 'success',
            'message'    => 'Registration successful. Welcome to AstroConnect!',
            'data'       => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * Login an existing customer or astrologer.
     *
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 403);
        }

        // Revoke old tokens
        $user->tokens()->delete();

        $token = $user->createToken('astroconnect-mobile')->plainTextToken;

        return response()->json([
            'status'     => 'success',
            'message'    => 'Login successful.',
            'data'       => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Return the authenticated user profile.
     *
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => [
                'user' => $request->user(),
            ],
        ]);
    }

    /**
     * Update user profile information (Kundli details & contact).
     *
     * PUT /api/v1/auth/profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'           => ['sometimes', 'string', 'max:255'],
            'phone'          => ['sometimes', 'nullable', 'string', 'max:20'],
            'gender'         => ['sometimes', Rule::in(['male', 'female', 'other'])],
            'date_of_birth'  => ['sometimes', 'nullable', 'date'],
            'time_of_birth'  => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
            'place_of_birth' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $user->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Profile updated successfully.',
            'data'    => [
                'user' => $user->fresh(),
            ],
        ]);
    }

    /**
     * Change the authenticated user's password.
     *
     * POST /api/v1/auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Password changed successfully.',
        ]);
    }

    /**
     * Logout the authenticated user (revoke current token).
     *
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out successfully.',
        ]);
    }
}
