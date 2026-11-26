@extends('layouts.admin')

@section('title', 'Astrologers Management')
@section('page-title', 'Astrologers Management')

@section('content')

{{-- Header Action Bar --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Astrologers Directory</h4>
        <p class="text-muted small mb-0">Manage certified astrologers, consultation pricing, and approval requests.</p>
    </div>
    <a href="{{ route('admin.astrologers.create') }}" class="btn btn-primary fw-semibold">
        <i class="bi bi-person-plus-fill me-2"></i>Add New Astrologer
    </a>
</div>

{{-- Filter Tabs & Search --}}
<div class="section-card mb-4">
    <div class="section-card__body py-3">
        <div class="row g-3 align-items-center">

            {{-- Status Filter Tabs --}}
            <div class="col-lg-8">
                <div class="btn-group flex-wrap" role="group">
                    <a href="{{ route('admin.astrologers.index') }}"
                       class="btn btn-sm {{ !request()->has('status') && !request()->has('verified') ? 'btn-primary' : 'btn-outline-secondary' }}">
                        All ({{ $counts['all'] }})
                    </a>
                    <a href="{{ route('admin.astrologers.index', ['status' => 'online']) }}"
                       class="btn btn-sm {{ request('status') === 'online' ? 'btn-success' : 'btn-outline-secondary' }}">
                        Online ({{ $counts['online'] }})
                    </a>
                    <a href="{{ route('admin.astrologers.index', ['status' => 'busy']) }}"
                       class="btn btn-sm {{ request('status') === 'busy' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
                        Busy ({{ $counts['busy'] }})
                    </a>
                    <a href="{{ route('admin.astrologers.index', ['status' => 'offline']) }}"
                       class="btn btn-sm {{ request('status') === 'offline' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                        Offline ({{ $counts['offline'] }})
                    </a>
                    <a href="{{ route('admin.astrologers.index', ['verified' => 0]) }}"
                       class="btn btn-sm {{ request('verified') === '0' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        Pending Approval ({{ $counts['pending'] }})
                    </a>
                </div>
            </div>

            {{-- Search Input --}}
            <div class="col-lg-4">
                <form method="GET" action="{{ route('admin.astrologers.index') }}">
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    @if (request('verified') !== null)
                        <input type="hidden" name="verified" value="{{ request('verified') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search by name, email, phone..."
                               value="{{ request('search') }}">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

{{-- Astrologers Table --}}
<div class="section-card">
    <div class="section-card__body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Astrologer</th>
                        <th>Specialties</th>
                        <th>Chat Rate</th>
                        <th>Call Rate</th>
                        <th>Rating</th>
                        <th>Verification</th>
                        <th>Live Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($astrologers as $astrologer)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary-subtle d-flex align-items-center justify-content-center astrologer-avatar flex-shrink-0">
                                        <i class="bi bi-person-fill text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.astrologers.show', $astrologer) }}" class="fw-bold text-decoration-none text-dark">
                                            {{ $astrologer->name }}
                                        </a>
                                        <div class="text-muted small">{{ $astrologer->email }}</div>
                                        <div class="text-muted astrologer-subtext">{{ $astrologer->experience_years }} yrs exp &middot; {{ $astrologer->total_consultations }} sessions</div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if (!empty($astrologer->specialties))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach (array_slice($astrologer->specialties, 0, 2) as $specialty)
                                            <span class="badge bg-light text-dark border">{{ $specialty }}</span>
                                        @endforeach
                                        @if (count($astrologer->specialties) > 2)
                                            <span class="badge bg-light text-muted border">+{{ count($astrologer->specialties) - 2 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>

                            <td class="fw-semibold">₹{{ number_format($astrologer->per_minute_chat_rate, 2) }}/m</td>
                            <td class="fw-semibold">₹{{ number_format($astrologer->per_minute_call_rate, 2) }}/m</td>

                            <td>
                                <span class="fw-bold">
                                    <i class="bi bi-star-fill text-warning astrologer-rating-star"></i>
                                    {{ number_format($astrologer->rating, 2) }}
                                </span>
                                <div class="text-muted astrologer-subtext">({{ $astrologer->total_reviews }})</div>
                            </td>

                            <td>
                                <form method="POST" action="{{ route('admin.astrologers.toggle-verify', $astrologer) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    @if ($astrologer->is_verified)
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2 fw-semibold" title="Click to unapprove">
                                            <i class="bi bi-patch-check-fill me-1"></i>Verified
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark py-0 px-2 fw-semibold" title="Click to approve">
                                            <i class="bi bi-hourglass-split me-1"></i>Pending
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <td>
                                <span class="badge-status {{ $astrologer->status_badge_class }}">
                                    {{ ucfirst($astrologer->status) }}
                                </span>
                            </td>

                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.astrologers.show', $astrologer) }}">
                                                <i class="bi bi-eye me-2 text-primary"></i>View Profile
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.astrologers.edit', $astrologer) }}">
                                                <i class="bi bi-pencil me-2 text-warning"></i>Edit Pricing & Details
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.astrologers.destroy', $astrologer) }}"
                                                  onsubmit="return confirm('Are you sure you want to delete astrologer {{ $astrologer->name }}? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i>Delete Astrologer
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-person-x fs-1 d-block mb-2 text-muted"></i>
                                No astrologers match the current filter or search criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($astrologers->hasPages())
        <div class="section-card__footer p-3 border-top">
            {{ $astrologers->links() }}
        </div>
    @endif
</div>

@endsection

