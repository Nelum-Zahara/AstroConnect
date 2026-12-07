<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletApiController extends Controller
{
    /**
     * Get current user's wallet balance and configuration.
     *
     * GET /api/v1/wallet
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $minRecharge     = (float) Setting::get('min_wallet_recharge', 50.00);
        $currencySymbol  = Setting::get('currency_symbol', '₹');
        $currencyCode    = Setting::get('currency_code', 'INR');

        return response()->json([
            'status' => 'success',
            'data'   => [
                'wallet_balance'   => (float) $user->wallet_balance,
                'currency_symbol'  => $currencySymbol,
                'currency_code'    => $currencyCode,
                'min_recharge'     => $minRecharge,
                'suggested_packs'  => [100, 250, 500, 1000, 2000],
            ],
        ]);
    }

    /**
     * Recharge user's wallet balance.
     *
     * POST /api/v1/wallet/recharge
     */
    public function recharge(Request $request): JsonResponse
    {
        $minRecharge = (float) Setting::get('min_wallet_recharge', 50.00);

        $validated = $request->validate([
            'amount'          => ['required', 'numeric', 'min:' . $minRecharge, 'max:100000'],
            'payment_method'  => ['nullable', 'string', 'in:upi,card,netbanking,wallet'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        if (config('services.payment.require_verification', false)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Direct wallet recharge requires verified payment gateway confirmation.',
            ], 403);
        }

        $user   = $request->user();
        $amount = round((float) $validated['amount'], 2);
        $referenceId = ! empty($validated['idempotency_key'])
            ? 'IDEM_' . $validated['idempotency_key']
            : 'TXN_' . strtoupper(Str::random(10));

        $result = DB::transaction(function () use ($user, $amount, $validated, $referenceId) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! empty($validated['idempotency_key'])) {
                $existing = Transaction::where('user_id', $lockedUser->id)
                    ->where('reference_id', $referenceId)
                    ->first();

                if ($existing) {
                    return [
                        'transaction' => $existing,
                        'new_balance' => (float) $lockedUser->wallet_balance,
                        'duplicate'   => true,
                    ];
                }
            }

            $lockedUser->creditWallet($amount);
            $lockedUser->refresh();

            $transaction = Transaction::create([
                'user_id'       => $lockedUser->id,
                'type'          => 'credit',
                'amount'        => $amount,
                'balance_after' => $lockedUser->wallet_balance,
                'description'   => 'Wallet Recharge (' . strtoupper($validated['payment_method'] ?? 'UPI') . ')',
                'reference_id'  => $referenceId,
                'status'        => 'completed',
            ]);

            return [
                'transaction' => $transaction,
                'new_balance' => (float) $lockedUser->wallet_balance,
                'duplicate'   => false,
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => $result['duplicate']
                ? 'Wallet recharge already processed.'
                : "Wallet successfully credited with {$amount}.",
            'data'    => [
                'new_balance' => $result['new_balance'],
                'transaction' => $result['transaction'],
            ],
        ]);
    }

    /**
     * Get transaction history for authenticated user.
     *
     * GET /api/v1/wallet/transactions
     */
    public function transactions(Request $request): JsonResponse
    {
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data'   => $transactions->items(),
            'meta'   => [
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
                'total'        => $transactions->total(),
            ],
        ]);
    }
}

