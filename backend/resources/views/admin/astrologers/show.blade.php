@extends('layouts.admin')

@section('title', 'Astrologer Profile — ' . $astrologer->name)
@section('page-title', 'Astrologer Profile')

@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ $astrologer->name }}</h4>
        <p class="text-muted small mb-0">Certified AstroConnect Astrology Consultant</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.astrologers.edit', $astrologer) }}" class="btn btn-warning btn-sm fw-semibold">
            <i class="bi bi-pencil me-1"></i>Edit Profile
        </a>
        <a href="{{ route('admin.astrologers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Directory
        </a>
    </div>
</div>

<div class="row g-4">

    {{-- Left Column: Avatar & Quick Info Card --}}
    <div class="col-lg-4">
        <div class="section-card text-center p-4 mb-4">
            <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center mb-3 astrologer-avatar--lg">
                <i class="bi bi-person-fill text-primary fs-1"></i>
            </div>
            <h5 class="fw-bold mb-1">{{ $astrologer->name }}</h5>
            <div class="text-muted small mb-3">{{ $astrologer->email }}</div>

            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge-status {{ $astrologer->status_badge_class }}">
                    {{ ucfirst($astrologer->status) }}
                </span>
                @if ($astrologer->is_verified)
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-patch-check-fill me-1"></i>Self-Verified (ID Card)
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                        <i class="bi bi-person-vcard me-1"></i>Awaiting ID Scan
                    </span>
                @endif
            </div>

            <hr>

            {{-- Read-only Identity Card Verification Status --}}
            <div class="text-start small">
                <div class="fw-bold text-muted text-uppercase mb-2">
                    <i class="bi bi-person-vcard me-1 text-primary"></i>Identity Card Verification
                </div>
                @if ($astrologer->is_verified)
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Method</span>
                        <span class="fw-semibold">{{ $astrologer->verification_method === 'self_id_scan' ? 'Self ID Card Scan' : 'Platform Verified' }}</span>
                    </div>
                    @if ($astrologer->id_card_type)
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Document</span>
                            <span class="fw-semibold">{{ \App\Models\Astrologer::availableIdCardTypes()[$astrologer->id_card_type] ?? strtoupper($astrologer->id_card_type) }}</span>
                        </div>
                    @endif
                    @if ($astrologer->masked_id_number)
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">ID Number</span>
                            <span class="fw-semibold">{{ $astrologer->masked_id_number }}</span>
                        </div>
                    @endif
                    @if ($astrologer->verified_at)
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Verified At</span>
                            <span class="fw-semibold">{{ $astrologer->verified_at->format('M d, Y h:i A') }}</span>
                        </div>
                    @endif
                    @if ($astrologer->id_card_image)
                        <div class="mt-3 text-center bg-light rounded p-2 border">
                            <a href="{{ asset('storage/' . $astrologer->id_card_image) }}" target="_blank" rel="noopener">
                                <img src="{{ asset('storage/' . $astrologer->id_card_image) }}"
                                     alt="Scanned Identity Card"
                                     class="rounded id-card-preview">
                            </a>
                            <div class="text-muted mt-1 astrologer-subtext">Scanned Identity Card (read-only)</div>
                        </div>
                    @endif
                @else
                    <div class="alert alert-warning mb-0 py-2 small">
                        Verification is completed by the astrologer themselves by scanning their Identity Card in the app.
                    </div>
                @endif
            </div>
        </div>

        {{-- Contact Details Card --}}
        <div class="section-card mb-4">
            <div class="section-card__header">
                <h5><i class="bi bi-telephone me-2 text-primary"></i>Contact Info</h5>
            </div>
            <div class="section-card__body">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted small">Phone</span>
                        <span class="fw-semibold small">{{ $astrologer->phone ?? 'Not provided' }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted small">Gender</span>
                        <span class="fw-semibold small">{{ ucfirst($astrologer->gender) }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted small">Experience</span>
                        <span class="fw-semibold small">{{ $astrologer->experience_years }} years</span>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted small">Registered On</span>
                        <span class="fw-semibold small">{{ $astrologer->created_at->format('M d, Y') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Right Column: Detailed Stats & Bio --}}
    <div class="col-lg-8">

        {{-- Stats Grid --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-md-3">
                <div class="card border-0 bg-light p-3 text-center rounded-3">
                    <div class="text-muted small mb-1">Chat Rate</div>
                    <div class="fs-4 fw-bold text-primary">₹{{ number_format($astrologer->per_minute_chat_rate, 0) }}</div>
                    <div class="text-muted astrologer-subtext">per minute</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card border-0 bg-light p-3 text-center rounded-3">
                    <div class="text-muted small mb-1">Call Rate</div>
                    <div class="fs-4 fw-bold text-success">₹{{ number_format($astrologer->per_minute_call_rate, 0) }}</div>
                    <div class="text-muted astrologer-subtext">per minute</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card border-0 bg-light p-3 text-center rounded-3">
                    <div class="text-muted small mb-1">Rating</div>
                    <div class="fs-4 fw-bold text-warning">
                        <i class="bi bi-star-fill text-warning astrologer-rating-star"></i>
                        {{ number_format($astrologer->rating, 2) }}
                    </div>
                    <div class="text-muted astrologer-subtext">{{ $astrologer->total_reviews }} reviews</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card border-0 bg-light p-3 text-center rounded-3">
                    <div class="text-muted small mb-1">Total Sessions</div>
                    <div class="fs-4 fw-bold text-dark">{{ number_format($astrologer->total_consultations) }}</div>
                    <div class="text-muted astrologer-subtext">completed</div>
                </div>
            </div>
        </div>

        {{-- Specialties Card --}}
        <div class="section-card mb-4">
            <div class="section-card__header">
                <h5><i class="bi bi-stars me-2 text-warning"></i>Expertise & Specialties</h5>
            </div>
            <div class="section-card__body">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold text-uppercase">Astrology Skills</label>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse ($astrologer->specialties ?? [] as $spec)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
                                {{ $spec }}
                            </span>
                        @empty
                            <span class="text-muted small">No specialties specified.</span>
                        @endforelse
                    </div>
                </div>

                <hr>

                <div>
                    <label class="form-label text-muted small fw-bold text-uppercase">Spoken Languages</label>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse ($astrologer->languages ?? [] as $lang)
                            <span class="badge bg-light text-dark border px-3 py-2">
                                <i class="bi bi-chat-quote me-1 text-muted"></i>{{ $lang }}
                            </span>
                        @empty
                            <span class="text-muted small">No languages specified.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Bio Card --}}
        <div class="section-card mb-4">
            <div class="section-card__header">
                <h5><i class="bi bi-card-text me-2 text-info"></i>Professional Biography</h5>
            </div>
            <div class="section-card__body">
                <p class="text-secondary leading-relaxed mb-0">
                    {{ $astrologer->bio ?? 'No biography has been added for this astrologer yet.' }}
                </p>
            </div>
        </div>

    </div>
</div>

@endsection

