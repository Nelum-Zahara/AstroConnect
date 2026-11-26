@extends('layouts.admin')

@section('title', 'Consultation #' . $consultation->id)
@section('page-title', 'Consultation #' . $consultation->id)

@section('content')

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.consultations.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Consultations
        </a>
        <div>
            <h4 class="fw-bold mb-0">Consultation #{{ $consultation->id }}</h4>
            <span class="text-muted small">
                {{ ucfirst($consultation->type) }} session • Created {{ $consultation->created_at?->format('d M Y, h:i A') }}
            </span>
        </div>
    </div>

    @if(in_array($consultation->status, ['pending', 'ongoing'], true))
        <form action="{{ route('admin.consultations.cancel', $consultation) }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-x-circle me-1"></i> Cancel Session
            </button>
        </form>
    @endif
</div>

<div class="row g-4">
    {{-- Session Summary & Billing --}}
    <div class="col-lg-5">
        <div class="section-card mb-4">
            <div class="section-card__header">
                <h5><i class="bi bi-info-circle me-2 text-primary"></i>Session & Billing</h5>
                @php $s = $consultation->status; @endphp
                <span class="badge rounded-pill
                    {{ $s === 'completed' ? 'bg-success' : ($s === 'ongoing' ? 'bg-warning text-dark' : ($s === 'cancelled' ? 'bg-danger' : 'bg-secondary')) }}">
                    {{ ucfirst($s) }}
                </span>
            </div>
            <div class="section-card__body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-5 text-muted mb-2">Customer</dt>
                    <dd class="col-sm-7 mb-2">
                        @if($consultation->user)
                            <a href="{{ route('admin.users.show', $consultation->user) }}" class="fw-semibold text-decoration-none">
                                {{ $consultation->user->name }}
                            </a>
                        @else
                            —
                        @endif
                    </dd>

                    <dt class="col-sm-5 text-muted mb-2">Astrologer</dt>
                    <dd class="col-sm-7 mb-2">
                        @if($consultation->astrologer)
                            <a href="{{ route('admin.astrologers.show', $consultation->astrologer) }}" class="fw-semibold text-decoration-none">
                                {{ $consultation->astrologer->name }}
                            </a>
                        @else
                            —
                        @endif
                    </dd>

                    <dt class="col-sm-5 text-muted mb-2">Session Type</dt>
                    <dd class="col-sm-7 mb-2">{{ ucfirst($consultation->type) }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Rate</dt>
                    <dd class="col-sm-7 mb-2">₹{{ number_format((float) $consultation->per_minute_rate, 2) }} / min</dd>

                    <dt class="col-sm-5 text-muted mb-2">Duration</dt>
                    <dd class="col-sm-7 mb-2">{{ $consultation->duration_minutes ?? 0 }} minutes</dd>

                    <dt class="col-sm-5 text-muted mb-2">Total Charged</dt>
                    <dd class="col-sm-7 mb-2 fw-bold text-success">₹{{ number_format((float) $consultation->total_amount, 2) }}</dd>

                    <dt class="col-sm-5 text-muted mb-2">Started At</dt>
                    <dd class="col-sm-7 mb-2">{{ $consultation->started_at?->format('d M Y, h:i:s A') ?? '—' }}</dd>

                    <dt class="col-sm-5 text-muted mb-0">Ended At</dt>
                    <dd class="col-sm-7 mb-0">{{ $consultation->ended_at?->format('d M Y, h:i:s A') ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="section-card">
            <div class="section-card__header">
                <h5><i class="bi bi-star-fill me-2 text-warning"></i>Customer Review</h5>
            </div>
            <div class="section-card__body">
                @if($consultation->rating)
                    <div class="mb-2">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $i <= $consultation->rating ? 'bi-star-fill text-warning' : 'bi-star text-muted' }}"></i>
                        @endfor
                        <span class="ms-2 fw-semibold">{{ $consultation->rating }}/5</span>
                    </div>
                    <p class="mb-0 text-muted small">{{ $consultation->review ?: 'No written review provided.' }}</p>
                @else
                    <p class="mb-0 text-muted small">Not rated yet.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Live Chat Transcript --}}
    <div class="col-lg-7">
        <div class="section-card h-100">
            <div class="section-card__header">
                <h5><i class="bi bi-chat-left-text me-2 text-primary"></i>Chat Transcript ({{ $consultation->messages->count() }})</h5>
            </div>
            <div class="section-card__body bg-light">
                @forelse ($consultation->messages as $msg)
                    @php $isUser = $msg->sender_type === 'user'; @endphp
                    <div class="d-flex flex-column {{ $isUser ? 'align-items-end' : 'align-items-start' }} mb-3">
                        <div class="small text-muted mb-1">
                            {{ $isUser ? ($consultation->user?->name ?? 'Customer') : ($consultation->astrologer?->name ?? 'Astrologer') }}
                            • {{ $msg->created_at?->format('h:i A') }}
                        </div>
                        <div class="rounded-3 px-3 py-2 shadow-sm w-75 {{ $isUser ? 'bg-primary text-white' : 'bg-white text-dark border' }}">
                            {{ $msg->message }}
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-chat-dots fs-2 d-block mb-2"></i>
                        No chat messages exchanged in this session yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection

