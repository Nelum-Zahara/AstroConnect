<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of platform customers.
     */
    public function index(Request $request): View
    {
        $query = User::where('role', 'user')
            ->withCount(['consultations', 'transactions']);

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all'           => User::where('role', 'user')->count(),
            'active'        => User::where('role', 'user')->where('is_active', true)->count(),
            'inactive'      => User::where('role', 'user')->where('is_active', false)->count(),
            'total_wallet'  => (float) User::where('role', 'user')->sum('wallet_balance'),
        ];

        return view('admin.users.index', compact('users', 'counts'));
    }

    /**
     * Display the specified customer's profile, birth details, wallet, and history.
     */
    public function show(User $user): View
    {
        $consultations = $user->consultations()
            ->with('astrologer')
            ->latest()
            ->take(15)
            ->get();

        $transactions = $user->transactions()
            ->latest()
            ->take(20)
            ->get();

        $summary = [
            'consultations_count' => $user->consultations()->count(),
            'total_recharged'     => (float) $user->transactions()->where('type', 'credit')->sum('amount'),
            'total_spent'         => (float) $user->transactions()->where('type', 'debit')->sum('amount'),
        ];

        return view('admin.users.show', compact('user', 'consultations', 'transactions', 'summary'));
    }

    /**
     * Activate or suspend a customer account.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Administrator accounts cannot be deactivated.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $state = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "User {$user->name} has been {$state}.");
    }

    /**
     * Manually credit or debit a user's wallet from the admin panel.
     */
    public function adjustWallet(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'type'        => ['required', 'in:credit,debit'],
            'amount'      => ['required', 'numeric', 'min:1', 'max:100000'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $amount = round((float) $validated['amount'], 2);

        $outcome = DB::transaction(function () use ($user, $validated, $amount) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($validated['type'] === 'debit') {
                if ((float) $lockedUser->wallet_balance < $amount) {
                    return false;
                }
                $lockedUser->debitWallet($amount);
            } else {
                $lockedUser->creditWallet($amount);
            }

            $lockedUser->refresh();

            Transaction::create([
                'user_id'       => $lockedUser->id,
                'type'          => $validated['type'],
                'amount'        => $amount,
                'balance_after' => $lockedUser->wallet_balance,
                'description'   => '[Admin] ' . $validated['description'],
                'reference_id'  => 'ADM-' . strtoupper(Str::random(8)),
                'status'        => 'completed',
            ]);

            return true;
        });

        if (! $outcome) {
            return back()->with('error', 'Insufficient wallet balance for this debit adjustment.');
        }

        $verb = $validated['type'] === 'credit' ? 'credited' : 'debited';

        return back()->with('success', "₹" . number_format($amount, 2) . " {$verb} for {$user->name}.");
    }
}

