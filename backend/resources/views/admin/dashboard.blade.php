@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

{{-- Stats Row --}}
<div class="row g-4 mb-4">

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--primary">
                <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Total Users</div>
                <div class="stat-card__value">{{ $stats['total_users'] }}</div>
                <div class="stat-card__sub">Registered on platform</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--warning">
                <i class="bi bi-person-badge-fill"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Astrologers</div>
                <div class="stat-card__value">{{ $stats['total_astrologers'] }}</div>
                <div class="stat-card__sub">{{ $stats['online_astrologers'] }} currently online</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--success">
                <i class="bi bi-chat-dots-fill"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Consultations Today</div>
                <div class="stat-card__value">{{ $stats['consultations_today'] }}</div>
                <div class="stat-card__sub">{{ $stats['total_consultations'] }} total</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--danger">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <div class="stat-card__body">
                <div class="stat-card__label">Revenue Today</div>
                <div class="stat-card__value">₹{{ number_format($stats['revenue_today'], 0) }}</div>
                <div class="stat-card__sub">₹{{ number_format($stats['revenue_total'], 0) }} total</div>
            </div>
        </div>
    </div>

</div>{{-- /.row stats --}}

{{-- Second Row --}}
<div class="row g-4">

    {{-- Recent Consultations --}}
    <div class="col-lg-8">
        <div class="section-card">
            <div class="section-card__header">
                <h5><i class="bi bi-chat-dots me-2 text-primary"></i>Recent Consultations</h5>
                <a href="{{ route('admin.consultations.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="section-card__body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#ID</th>
                                <th>User</th>
                                <th>Astrologer</th>
                                <th>Type</th>
                                <th>Duration</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentConsultations as $consultation)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.consultations.show', $consultation) }}" class="fw-semibold text-decoration-none">
                                            #{{ $consultation->id }}
                                        </a>
                                    </td>
                                    <td>{{ $consultation->user?->name ?? '—' }}</td>
                                    <td>{{ $consultation->astrologer?->name ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary">
                                            {{ ucfirst($consultation->type ?? 'chat') }}
                                        </span>
                                    </td>
                                    <td>{{ $consultation->duration_minutes ?? 0 }} min</td>
                                    <td>₹{{ number_format((float) $consultation->total_amount, 2) }}</td>
                                    <td>
                                        @php $s = $consultation->status ?? 'pending'; @endphp
                                        <span class="badge rounded-pill
                                            {{ $s === 'completed' ? 'bg-success' : ($s === 'ongoing' ? 'bg-warning text-dark' : ($s === 'cancelled' ? 'bg-danger' : 'bg-secondary')) }}">
                                            {{ ucfirst($s) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No consultations yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Astrologers --}}
    <div class="col-lg-4">
        <div class="section-card h-100">
            <div class="section-card__header">
                <h5><i class="bi bi-star-fill me-2 text-warning"></i>Top Astrologers</h5>
                <a href="{{ route('admin.astrologers.index') }}" class="btn btn-sm btn-outline-primary">See All</a>
            </div>
            <div class="section-card__body">
                @forelse ($topAstrologers as $astrologer)
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle bg-primary-subtle d-flex align-items-center justify-content-center flex-shrink-0 astrologer-avatar">
                            <i class="bi bi-person-fill text-primary"></i>
                        </div>
                        <div class="flex-grow-1 min-width-0">
                            <div class="fw-bold small text-truncate">{{ $astrologer->name ?? 'Astrologer' }}</div>
                            <div class="text-muted astrologer-subtext text-truncate">
                                {{ !empty($astrologer->specialties) ? implode(', ', $astrologer->specialties) : 'Vedic Astrology' }}
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="small fw-bold">
                                <i class="bi bi-star-fill text-warning astrologer-rating-star"></i>
                                {{ number_format($astrologer->rating ?? 0, 1) }}
                            </div>
                            <span class="badge-status badge-status--{{ $astrologer->status ?? 'offline' }}">
                                {{ ucfirst($astrologer->status ?? 'offline') }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-person-badge fs-3 d-block mb-2"></i>
                        No astrologers yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>{{-- /.row second --}}

@endsection

