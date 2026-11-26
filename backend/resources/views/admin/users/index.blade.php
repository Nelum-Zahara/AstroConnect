@extends('layouts.admin')

@section('title', 'Users Management')
@section('page-title', 'Users Management')

@section('content')

{{-- Header Action Bar --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Registered Customers</h4>
        <p class="text-muted small mb-0">View Flutter app & web customers, birth profiles, wallet balances, and account status.</p>
    </div>
    <div class="bg-white border rounded-3 px-3 py-2 shadow-sm">
        <span class="text-muted small me-2">Combined Customer Wallets:</span>
        <span class="fw-bold text-success">₹{{ number_format($counts['total_wallet'], 2) }}</span>
    </div>
</div>

{{-- Filter Tabs & Search --}}
<div class="section-card mb-4">
    <div class="section-card__body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-6">
                <div class="btn-group flex-wrap" role="group">
                    <a href="{{ route('admin.users.index') }}"
                       class="btn btn-sm {{ !request()->filled('status') ? 'btn-primary' : 'btn-outline-secondary' }}">
                        All ({{ $counts['all'] }})
                    </a>
                    <a href="{{ route('admin.users.index', ['status' => 'active']) }}"
                       class="btn btn-sm {{ request('status') === 'active' ? 'btn-success' : 'btn-outline-secondary' }}">
                        Active ({{ $counts['active'] }})
                    </a>
                    <a href="{{ route('admin.users.index', ['status' => 'inactive']) }}"
                       class="btn btn-sm {{ request('status') === 'inactive' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        Suspended ({{ $counts['inactive'] }})
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <form action="{{ route('admin.users.index') }}" method="GET" class="d-flex gap-2">
                    @if(request()->filled('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               name="search"
                               class="form-control border-start-0"
                               placeholder="Search by name, email, or phone..."
                               value="{{ request('search') }}">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Users Table --}}
<div class="section-card">
    <div class="section-card__body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Birth Details</th>
                        <th class="text-center">Consultations</th>
                        <th class="text-end">Wallet Balance</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary-subtle d-flex align-items-center justify-content-center flex-shrink-0 astrologer-avatar">
                                        <span class="fw-bold text-primary small">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.users.show', $user) }}" class="fw-semibold text-decoration-none text-dark">
                                            {{ $user->name }}
                                        </a>
                                        <div class="small text-muted">Joined {{ $user->created_at?->format('d M Y') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small">{{ $user->email }}</div>
                                <div class="small text-muted">{{ $user->phone ?: 'No phone' }}</div>
                            </td>
                            <td>
                                @if($user->date_of_birth || $user->place_of_birth)
                                    <div class="small">{{ $user->date_of_birth?->format('d M Y') ?? '—' }} {{ $user->time_of_birth ? '• ' . $user->time_of_birth : '' }}</div>
                                    <div class="small text-muted">{{ $user->place_of_birth ?: '—' }}</div>
                                @else
                                    <span class="small text-muted">Not set</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info rounded-pill">{{ $user->consultations_count }}</span>
                            </td>
                            <td class="text-end fw-semibold text-success">
                                ₹{{ number_format((float) $user->wallet_balance, 2) }}
                            </td>
                            <td>
                                @if($user->is_active)
                                    <span class="badge bg-success-subtle text-success rounded-pill">Active</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill">Suspended</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary" title="View Profile & Wallet">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="btn btn-sm {{ $user->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                title="{{ $user->is_active ? 'Suspend User' : 'Activate User' }}">
                                            <i class="bi {{ $user->is_active ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                No customers match your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($users->hasPages())
        <div class="p-3 border-top">
            {{ $users->links() }}
        </div>
    @endif
</div>

@endsection

