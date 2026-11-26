@extends('layouts.admin')

@section('title', 'Consultations')
@section('page-title', 'Consultations')

@section('content')

{{-- Header Action Bar --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Consultations & Chat Sessions</h4>
        <p class="text-muted small mb-0">Monitor live sessions, completed consultation receipts, ratings, and chat transcripts from the Flutter app.</p>
    </div>
</div>

{{-- Filter Tabs & Search --}}
<div class="section-card mb-4">
    <div class="section-card__body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="btn-group flex-wrap" role="group">
                    <a href="{{ route('admin.consultations.index') }}"
                       class="btn btn-sm {{ !request()->filled('status') ? 'btn-primary' : 'btn-outline-secondary' }}">
                        All ({{ $counts['all'] }})
                    </a>
                    <a href="{{ route('admin.consultations.index', ['status' => 'ongoing']) }}"
                       class="btn btn-sm {{ request('status') === 'ongoing' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
                        Ongoing ({{ $counts['ongoing'] }})
                    </a>
                    <a href="{{ route('admin.consultations.index', ['status' => 'completed']) }}"
                       class="btn btn-sm {{ request('status') === 'completed' ? 'btn-success' : 'btn-outline-secondary' }}">
                        Completed ({{ $counts['completed'] }})
                    </a>
                    <a href="{{ route('admin.consultations.index', ['status' => 'pending']) }}"
                       class="btn btn-sm {{ request('status') === 'pending' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                        Pending ({{ $counts['pending'] }})
                    </a>
                    <a href="{{ route('admin.consultations.index', ['status' => 'cancelled']) }}"
                       class="btn btn-sm {{ request('status') === 'cancelled' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        Cancelled ({{ $counts['cancelled'] }})
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <form action="{{ route('admin.consultations.index') }}" method="GET" class="d-flex gap-2">
                    @if(request()->filled('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               name="search"
                               class="form-control border-start-0"
                               placeholder="Search #ID, user, or astrologer..."
                               value="{{ request('search') }}">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'type']))
                        <a href="{{ route('admin.consultations.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Consultations Table --}}
<div class="section-card">
    <div class="section-card__body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Astrologer</th>
                        <th>Type</th>
                        <th>Rate / Duration</th>
                        <th>Amount</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($consultations as $consultation)
                        <tr>
                            <td>
                                <a href="{{ route('admin.consultations.show', $consultation) }}" class="fw-bold text-decoration-none">
                                    #{{ $consultation->id }}
                                </a>
                                <div class="small text-muted">{{ $consultation->created_at?->format('d M, H:i') }}</div>
                            </td>
                            <td>
                                @if($consultation->user)
                                    <a href="{{ route('admin.users.show', $consultation->user) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $consultation->user->name }}
                                    </a>
                                    <div class="small text-muted">{{ $consultation->user->email }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $consultation->astrologer?->name ?? '—' }}</div>
                                <div class="small text-muted">{{ $consultation->messages_count }} messages</div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">
                                    <i class="bi {{ $consultation->type === 'call' ? 'bi-telephone-fill' : ($consultation->type === 'video' ? 'bi-camera-video-fill' : 'bi-chat-dots-fill') }} me-1"></i>
                                    {{ ucfirst($consultation->type) }}
                                </span>
                            </td>
                            <td>
                                <div class="small">₹{{ number_format((float) $consultation->per_minute_rate, 2) }}/min</div>
                                <div class="small text-muted">{{ $consultation->duration_minutes ?? 0 }} min</div>
                            </td>
                            <td class="fw-semibold">
                                ₹{{ number_format((float) $consultation->total_amount, 2) }}
                            </td>
                            <td>
                                @if($consultation->rating)
                                    <span class="badge bg-warning-subtle text-dark">
                                        <i class="bi bi-star-fill text-warning me-1"></i>{{ $consultation->rating }}/5
                                    </span>
                                @else
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @php $s = $consultation->status; @endphp
                                <span class="badge rounded-pill
                                    {{ $s === 'completed' ? 'bg-success' : ($s === 'ongoing' ? 'bg-warning text-dark' : ($s === 'cancelled' ? 'bg-danger' : 'bg-secondary')) }}">
                                    {{ ucfirst($s) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.consultations.show', $consultation) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-chat-left-text"></i> Details
                                    </a>
                                    @if(in_array($consultation->status, ['pending', 'ongoing'], true))
                                        <form action="{{ route('admin.consultations.cancel', $consultation) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Force Cancel">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-chat-square-dots fs-2 d-block mb-2"></i>
                                No consultations recorded yet. Initiate one from the Flutter app or Postman to see it here live.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($consultations->hasPages())
        <div class="p-3 border-top">
            {{ $consultations->links() }}
        </div>
    @endif
</div>

@endsection

