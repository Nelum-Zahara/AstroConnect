<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display all wallet & consultation payment transactions.
     */
    public function index(Request $request): View
    {
        return $this->renderLedger($request, false);
    }

    /**
     * Display wallet recharge (credit) transactions.
     */
    public function walletRecharges(Request $request): View
    {
        return $this->renderLedger($request, true);
    }

    /**
     * Shared query builder for Payments and Wallet Recharges views.
     */
    private function renderLedger(Request $request, bool $rechargesOnly): View
    {
        $query = Transaction::with('user');

        if ($rechargesOnly) {
            $query->where('type', 'credit');
        } elseif ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('reference_id', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total_credits' => (float) Transaction::where('type', 'credit')->sum('amount'),
            'total_debits'  => (float) Transaction::where('type', 'debit')->sum('amount'),
            'credits_today' => (float) Transaction::where('type', 'credit')->whereDate('created_at', today())->sum('amount'),
            'count'         => Transaction::count(),
        ];

        return view('admin.transactions.index', compact('transactions', 'summary', 'rechargesOnly'));
    }
}

