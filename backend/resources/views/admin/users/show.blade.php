@extends('layouts.admin')

@section('title', $user->name . ' — Customer Profile')
@section('page-title', 'Customer Profile')

@section('content')

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
        </a>
        <div>
            <h4 class="fw-bold mb-0">{{ $user->name }}</h4>
            <span class="text-muted small">{{ $user->email }} • Customer #{{ $user->id }}</span>
        </div>
    </div>

    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-sm {{ $user->is_active ? 'btn-outline-warning' : 'btn-success' }}">
            <i class="bi {{ $user->is_active ? 'bi-slash-circle' : 'bi-check-circle' }} me-1"></i>
            {{ $user->is_active ? 'Suspend Account' : 'Activate Account' }}
        </button>
    </form>
</div>

<div class="row g-4 mb-4">
    {{-- Customer Info & Birth Chart Details --}}
    <div class="col-lg-5">
        <div class="section-card h-100">
            <div class="section-card__header">
                <h5><i class="bi bi-person-vcard me-2 text-primary"></i>Customer & Birth Profile</h5>
                <span class="badge rounded-pill {{ $user->is_active ? 'bg-success' : 'bg-danger' }}">
                    {{ $user->is_active ? 'Active' : 'Suspended' }}
                </span>
            </div>
            <div class="section-card__body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-5 text-muted mb-2">Phone</dt>
                    <dd class="col-sm-7 mb-2">{{ $user->phone ?: 'Not provided' }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Gender</dt>
                    <dd class="col-sm-7 mb-2">{{ $user->gender ? ucfirst($user->gender) : 'Not set' }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Date of Birth</dt>
                    <dd class="col-sm-7 mb-2">{{ $user->date_of_birth?->format('d M Y') ?? 'Not set' }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Time of Birth</dt>
                    <dd class="col-sm-7 mb-2">{{ $user->time_of_birth ?: 'Not set' }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Place of Birth</dt>
                    <dd class="col-sm-7 mb-2">{{ $user->place_of_birth ?: 'Not set' }}</dd>

                    <dt class="col-sm-5 text-muted mb-0">Member Since</dt>
                    <dd class="col-sm-7 mb-0">{{ $user->created_at?->format('d M Y, h:i A') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    {{-- Wallet Balance & Manual Adjustment --}}
    <div class="col-lg-7">
        <div class="section-card h-100">
            <div class="section-card__header">
                <h5><i class="bi bi-wallet2 me-2 text-success"></i>Wallet & Quick Adjustment</h5>
                <span class="fs-5 fw-bold text-success">₹{{ number_format((float) $user->wallet_balance, 2) }}</span>
            </div>
            <div class="section-card__body">
                <div class="row g-3 mb-4 text-center">
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="small text-muted">Consultations</div>
                            <div class="fw-bold fs-5">{{ $summary['consultations_count'] }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="small text-muted">Total Recharged</div>
                            <div class="fw-bold fs-5 text-success">₹{{ number_format($summary['total_recharged'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="small text-muted">Total Spent</div>
                            <div class="fw-bold fs-5 text-danger">₹{{ number_format($summary['total_spent'], 0) }}</div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('admin.users.wallet', $user) }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label for="type" class="form-label small fw-semibold">Action</label>
                        <select name="type" id="type" class="form-select form-select-sm" required>
                            <option value="credit">Credit (+)</option>
                            <option value="debit">Debit (-)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="amount" class="form-label small fw-semibold">Amount (₹)</label>
                        <input type="number" step="0.01" min="1" max="100000" name="amount" id="amount" class="form-control form-control-sm" placeholder="e.g. 200" required>
                    </div>
                    <div class="col-md-4">
                        <label for="description" class="form-label small fw-semibold">Reason / Note</label>
                        <input type="text" name="description" id="description" class="form-control form-control-sm" placeholder="Bonus / Refund / Correction" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Apply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Recent Consultations & Wallet Transactions --}}
<div class="row g-4">
    <div class="col-lg-6">
        <div class="section-card">
            <div class="section-card__header">
                <h5><i class="bi bi-chat-dots me-2 text-primary"></i>Recent Consultations</h5>
            </div>
            <div class="section-card__body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#ID</th>
                                <th>Astrologer</th>
                                <th>Type</th>
                                <th>Duration</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($consultations as $consultation)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.consultations.show', $consultation) }}" class="fw-semibold text-decoration-none">
                                            #{{ $consultation->id }}
                                        </a>
                                    </td>
                                    <td>{{ $consultation->astrologer?->name ?? '—' }}</td>
                                    <td>{{ ucfirst($consultation->type) }}</td>
                                    <td>{{ $consultation->duration_minutes ?? 0 }} min</td>
                                    <td>₹{{ number_format((float) $consultation->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $consultation->status === 'completed' ? 'bg-success' : ($consultation->status === 'ongoing' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                            {{ ucfirst($consultation->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No consultations yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="section-card">
            <div class="section-card__header">
                <h5><i class="bi bi-receipt me-2 text-success"></i>Wallet Transactions</h5>
            </div>
            <div class="section-card__body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Ref</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $txn)
                                <tr>
                                    <td class="text-muted">{{ $txn->reference_id }}</td>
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
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No wallet transactions yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

