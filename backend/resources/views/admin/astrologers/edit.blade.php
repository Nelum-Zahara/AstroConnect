@extends('layouts.admin')

@section('title', 'Edit Astrologer — ' . $astrologer->name)
@section('page-title', 'Edit Astrologer')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-10">

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Edit Astrologer: {{ $astrologer->name }}</h4>
                <p class="text-muted small mb-0">Modify consultation rates, verification, expertise, and personal profile.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.astrologers.show', $astrologer) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-eye me-1"></i>View Profile
                </a>
                <a href="{{ route('admin.astrologers.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.astrologers.update', $astrologer) }}">
            @csrf
            @method('PUT')

            {{-- 1. Basic Information --}}
            <div class="section-card mb-4">
                <div class="section-card__header">
                    <h5><i class="bi bi-person-lines-fill me-2 text-primary"></i>Personal Information</h5>
                </div>
                <div class="section-card__body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="name">Full Name <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="name"
                                   name="name"
                                   value="{{ old('name', $astrologer->name) }}"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="email">Email Address <span class="text-danger">*</span></label>
                            <input type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   id="email"
                                   name="email"
                                   value="{{ old('email', $astrologer->email) }}"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="phone">Phone / WhatsApp</label>
                            <input type="text"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone', $astrologer->phone) }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="gender">Gender <span class="text-danger">*</span></label>
                            <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required>
                                <option value="male" {{ old('gender', $astrologer->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender', $astrologer->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ old('gender', $astrologer->gender) === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="experience_years">Experience (Years) <span class="text-danger">*</span></label>
                            <input type="number"
                                   class="form-control @error('experience_years') is-invalid @enderror"
                                   id="experience_years"
                                   name="experience_years"
                                   value="{{ old('experience_years', $astrologer->experience_years) }}"
                                   min="0"
                                   max="80"
                                   required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Consultation Rates & Status --}}
            <div class="section-card mb-4">
                <div class="section-card__header">
                    <h5><i class="bi bi-currency-rupee me-2 text-success"></i>Pricing & Availability</h5>
                </div>
                <div class="section-card__body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="per_minute_chat_rate">
                                Chat Rate Per Minute (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number"
                                       step="0.5"
                                       min="1"
                                       class="form-control @error('per_minute_chat_rate') is-invalid @enderror"
                                       id="per_minute_chat_rate"
                                       name="per_minute_chat_rate"
                                       value="{{ old('per_minute_chat_rate', $astrologer->per_minute_chat_rate) }}"
                                       required>
                                <span class="input-group-text">/min</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="per_minute_call_rate">
                                Call Rate Per Minute (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number"
                                       step="0.5"
                                       min="1"
                                       class="form-control @error('per_minute_call_rate') is-invalid @enderror"
                                       id="per_minute_call_rate"
                                       name="per_minute_call_rate"
                                       value="{{ old('per_minute_call_rate', $astrologer->per_minute_call_rate) }}"
                                       required>
                                <span class="input-group-text">/min</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="status">Live Status <span class="text-danger">*</span></label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                <option value="offline" {{ old('status', $astrologer->status) === 'offline' ? 'selected' : '' }}>Offline</option>
                                <option value="online" {{ old('status', $astrologer->status) === 'online' ? 'selected' : '' }}>Online</option>
                                <option value="busy" {{ old('status', $astrologer->status) === 'busy' ? 'selected' : '' }}>Busy</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="is_verified"
                                       name="is_verified"
                                       value="1"
                                       {{ old('is_verified', $astrologer->is_verified) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold small" for="is_verified">
                                    Mark as Verified & Approved Consultant
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Specialties & Languages --}}
            <div class="section-card mb-4">
                <div class="section-card__header">
                    <h5><i class="bi bi-stars me-2 text-warning"></i>Expertise & Spoken Languages</h5>
                </div>
                <div class="section-card__body">
                    <div class="mb-4">
                        <label class="form-label fw-semibold small d-block mb-2">Astrology Specialties</label>
                        <div class="row g-2">
                            @php $currentSpecs = (array) old('specialties', $astrologer->specialties ?? []); @endphp
                            @foreach ($availableSpecialties as $spec)
                                <div class="col-sm-6 col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="specialties[]"
                                               value="{{ $spec }}"
                                               id="spec_{{ $loop->index }}"
                                               {{ in_array($spec, $currentSpecs) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="spec_{{ $loop->index }}">
                                            {{ $spec }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <hr>

                    <div>
                        <label class="form-label fw-semibold small d-block mb-2">Languages Spoken</label>
                        <div class="row g-2">
                            @php $currentLangs = (array) old('languages', $astrologer->languages ?? []); @endphp
                            @foreach ($availableLanguages as $lang)
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="languages[]"
                                               value="{{ $lang }}"
                                               id="lang_{{ $loop->index }}"
                                               {{ in_array($lang, $currentLangs) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="lang_{{ $loop->index }}">
                                            {{ $lang }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Biography --}}
            <div class="section-card mb-4">
                <div class="section-card__header">
                    <h5><i class="bi bi-card-text me-2 text-info"></i>Professional Bio</h5>
                </div>
                <div class="section-card__body">
                    <label class="form-label fw-semibold small" for="bio">Bio & Background Description</label>
                    <textarea class="form-control @error('bio') is-invalid @enderror"
                              id="bio"
                              name="bio"
                              rows="4">{{ old('bio', $astrologer->bio) }}</textarea>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.astrologers.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 fw-bold">
                    <i class="bi bi-check2-circle me-2"></i>Update Astrologer
                </button>
            </div>

        </form>

    </div>
</div>

@endsection

