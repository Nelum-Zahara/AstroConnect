@extends('layouts.admin')

@section('title', $rechargesOnly ? 'Wallet Recharges' : 'Payments & Transactions')
@section('page-title', $rechargesOnly ? 'Wallet Recharges' : 'Payments & Transactions')

@section('content')

{{-- Header --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ $rechargesOnly ? 'Wallet Recharges' : 'Payments & Wallet Ledger' }}</h4>
        <p class="text-muted small mb-0">
            {{ $rechargesOnly ? 'All customer wallet credits from the mobile app, API, and admin adjustments.' : 'Complete financial ledger across wallet recharges and consultation debits.' }}
        </p>
    </div>
</div>

{{-- Finance Summary Cards --}}
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--success">
                <i class="bi bi-arrow-down-left-circle-fill"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Total Wallet Credits</div>
                <div class="stat-card__value">₹{{ number_format($summary['total_credits'], 2) }}</div>
                <div class="stat-card__sub">₹{{ number_format($summary['credits_today'], 2) }} added today</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--danger">
                <i class="bi bi-arrow-up-right-circle-fill"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Consultation Debits</div>
                <div class="stat-card__value">₹{{ number_format($summary['total_debits'], 2) }}</div>
                <div class="stat-card__sub">Deducted from user wallets</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--primary">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Total Transactions</div>
                <div class="stat-card__value">{{ $summary['count'] }}</div>
                <div class="stat-card__sub">All recorded ledger entries</div>
            </div>
        </div>
    </div>
</div>

{{-- Filters & Search --}}
<div class="section-card mb-4">
    <div class="section-card__body py-3">
        <div class="row g-3 align-items-center">
            @if(!$rechargesOnly)
                <div class="col-lg-6">
                    <div class="btn-group" role="group">
                        <a href="{{ route('admin.payments.index') }}"
                           class="btn btn-sm {{ !request()->filled('type') ? 'btn-primary' : 'btn-outline-secondary' }}">
                            All Entries
                        </a>
                        <a href="{{ route('admin.payments.index', ['type' => 'credit']) }}"
                           class="btn btn-sm {{ request('type') === 'credit' ? 'btn-success' : 'btn-outline-secondary' }}">
                            Credits (+)
                        </a>
                        <a href="{{ route('admin.payments.index', ['type' => 'debit']) }}"
                           class="btn btn-sm {{ request('type') === 'debit' ? 'btn-danger' : 'btn-outline-secondary' }}">
                            Debits (-)
                        </a>
                    </div>
                </div>
            @endif

            <div class="{{ $rechargesOnly ? 'col-lg-12' : 'col-lg-6' }}">
                <form action="{{ $rechargesOnly ? route('admin.wallet.index') : route('admin.payments.index') }}" method="GET" class="d-flex gap-2">
                    @if(!$rechargesOnly && request()->filled('type'))
                        <input type="hidden" name="type" value="{{ request('type') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               name="search"
                               class="form-control border-start-0"
                               placeholder="Search reference ID, description, or customer name/email..."
                               value="{{ request('search') }}">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    @if(request()->hasAny(['search', 'type']))
                        <a href="{{ $rechargesOnly ? route('admin.wallet.index') : route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Ledger Table --}}
<div class="section-card">
    <div class="section-card__body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date & Ref</th>
                        <th>Customer</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Balance After</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $txn)
                        <tr>
                            <td>
                                <div class="small fw-semibold">{{ $txn->reference_id }}</div>
                                <div class="small text-muted">{{ $txn->created_at?->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                @if($txn->user)
                                    <a href="{{ route('admin.users.show', $txn->user) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $txn->user->name }}
                                    </a>
                                    <div class="small text-muted">{{ $txn->user->email }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $txn->description }}</td>
                            <td>
                                <span class="badge {{ $txn->type === 'credit' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ ucfirst($txn->type) }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold {{ $txn->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                {{ $txn->type === 'credit' ? '+' : '-' }}₹{{ number_format((float) $txn->amount, 2) }}
                            </td>
                            <td class="text-end">₹{{ number_format((float) $txn->balance_after, 2) }}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success rounded-pill">{{ ucfirst($txn->status ?? 'completed') }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-wallet2 fs-2 d-block mb-2"></i>
                                No transactions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($transactions->hasPages())
        <div class="p-3 border-top">
            {{ $transactions->links() }}
        </div>
    @endif
</div>

@endsection

