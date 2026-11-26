@extends('layouts.admin')

@section('title', 'Platform Settings')
@section('page-title', 'Platform Settings')

@section('content')

<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PUT')

    <div class="row g-4">

        {{-- Left: Tab Navigation --}}
        <div class="col-lg-3">
            <div class="section-card sticky-top">
                <div class="section-card__header">
                    <h5><i class="bi bi-sliders me-2 text-primary"></i>Configuration</h5>
                </div>
                <div class="section-card__body p-2">
                    <div class="nav flex-column nav-pills" id="settings-tabs" role="tablist">
                        <button class="nav-link text-start active d-flex align-items-center gap-2 py-2 px-3 fw-semibold"
                                id="tab-general-btn"
                                data-bs-toggle="pill"
                                data-bs-target="#tab-general"
                                type="button"
                                role="tab">
                            <i class="bi bi-globe text-primary"></i>
                            General & Contact
                        </button>

                        <button class="nav-link text-start d-flex align-items-center gap-2 py-2 px-3 fw-semibold"
                                id="tab-pricing-btn"
                                data-bs-toggle="pill"
                                data-bs-target="#tab-pricing"
                                type="button"
                                role="tab">
                            <i class="bi bi-currency-rupee text-success"></i>
                            Pricing & Commission
                        </button>

                        <button class="nav-link text-start d-flex align-items-center gap-2 py-2 px-3 fw-semibold"
                                id="tab-astrologers-btn"
                                data-bs-toggle="pill"
                                data-bs-target="#tab-astrologers"
                                type="button"
                                role="tab">
                            <i class="bi bi-person-badge text-warning"></i>
                            Astrologer Rules
                        </button>

                        <button class="nav-link text-start d-flex align-items-center gap-2 py-2 px-3 fw-semibold"
                                id="tab-system-btn"
                                data-bs-toggle="pill"
                                data-bs-target="#tab-system"
                                type="button"
                                role="tab">
                            <i class="bi bi-shield-lock text-danger"></i>
                            System & Notice
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Tab Contents --}}
        <div class="col-lg-9">
            <div class="tab-content" id="settings-tabs-content">

                {{-- Tab 1: General & Contact --}}
                <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
                    <div class="section-card mb-4">
                        <div class="section-card__header">
                            <h5><i class="bi bi-globe me-2 text-primary"></i>General Platform Details</h5>
                        </div>
                        <div class="section-card__body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="app_name">Platform Name</label>
                                    <input type="text"
                                           class="form-control @error('app_name') is-invalid @enderror"
                                           id="app_name"
                                           name="app_name"
                                           value="{{ old('app_name', $settings['app_name'] ?? 'AstroConnect') }}"
                                           required>
                                    @error('app_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="timezone">Default Timezone</label>
                                    <input type="text"
                                           class="form-control @error('timezone') is-invalid @enderror"
                                           id="timezone"
                                           name="timezone"
                                           value="{{ old('timezone', $settings['timezone'] ?? 'Asia/Kolkata') }}"
                                           required>
                                    @error('timezone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="support_email">Official Support Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email"
                                               class="form-control @error('support_email') is-invalid @enderror"
                                               id="support_email"
                                               name="support_email"
                                               value="{{ old('support_email', $settings['support_email'] ?? '') }}"
                                               required>
                                    </div>
                                    @error('support_email')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="support_phone">Customer Helpline / WhatsApp</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="text"
                                               class="form-control @error('support_phone') is-invalid @enderror"
                                               id="support_phone"
                                               name="support_phone"
                                               value="{{ old('support_phone', $settings['support_phone'] ?? '') }}">
                                    </div>
                                    @error('support_phone')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="currency_symbol">Currency Symbol</label>
                                    <input type="text"
                                           class="form-control @error('currency_symbol') is-invalid @enderror"
                                           id="currency_symbol"
                                           name="currency_symbol"
                                           value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="currency_code">Currency Code (ISO)</label>
                                    <input type="text"
                                           class="form-control @error('currency_code') is-invalid @enderror"
                                           id="currency_code"
                                           name="currency_code"
                                           value="{{ old('currency_code', $settings['currency_code'] ?? 'INR') }}"
                                           required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Pricing & Commission --}}
                <div class="tab-pane fade" id="tab-pricing" role="tabpanel">
                    <div class="section-card mb-4">
                        <div class="section-card__header">
                            <h5><i class="bi bi-currency-rupee me-2 text-success"></i>Revenue & Wallet Policy</h5>
                        </div>
                        <div class="section-card__body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="platform_commission">
                                        Platform Commission (%)
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               step="0.1"
                                               min="0"
                                               max="100"
                                               class="form-control @error('platform_commission') is-invalid @enderror"
                                               id="platform_commission"
                                               name="platform_commission"
                                               value="{{ old('platform_commission', $settings['platform_commission'] ?? '20') }}"
                                               required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="form-text small">
                                        Percentage retained by AstroConnect per consultation session.
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="min_wallet_recharge">
                                        Minimum Wallet Recharge (₹)
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number"
                                               min="1"
                                               class="form-control @error('min_wallet_recharge') is-invalid @enderror"
                                               id="min_wallet_recharge"
                                               name="min_wallet_recharge"
                                               value="{{ old('min_wallet_recharge', $settings['min_wallet_recharge'] ?? '50') }}"
                                               required>
                                    </div>
                                    <div class="form-text small">
                                        Smallest amount customer can add to their balance.
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="card p-3 border-light-subtle bg-light">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   role="switch"
                                                   id="free_first_consultation"
                                                   name="free_first_consultation"
                                                   value="1"
                                                   {{ old('free_first_consultation', $settings['free_first_consultation'] ?? '1') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="free_first_consultation">
                                                Free First Consultation Promotion
                                            </label>
                                        </div>
                                        <div class="text-muted small">
                                            Offer new users their first consultation free up to specified minutes (like AstroTalk).
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="free_consultation_minutes">
                                        Free Session Duration (Minutes)
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               min="1"
                                               max="60"
                                               class="form-control @error('free_consultation_minutes') is-invalid @enderror"
                                               id="free_consultation_minutes"
                                               name="free_consultation_minutes"
                                               value="{{ old('free_consultation_minutes', $settings['free_consultation_minutes'] ?? '5') }}"
                                               required>
                                        <span class="input-group-text">min</span>
                                    </div>
                                    <div class="form-text small">
                                        Minutes granted for promotional first session.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 3: Astrologer Rules --}}
                <div class="tab-pane fade" id="tab-astrologers" role="tabpanel">
                    <div class="section-card mb-4">
                        <div class="section-card__header">
                            <h5><i class="bi bi-person-badge me-2 text-warning"></i>Astrologer Verification & Rules</h5>
                        </div>
                        <div class="section-card__body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card p-3 border-light-subtle bg-light">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   role="switch"
                                                   id="auto_approve_astrologers"
                                                   name="auto_approve_astrologers"
                                                   value="1"
                                                   {{ old('auto_approve_astrologers', $settings['auto_approve_astrologers'] ?? '0') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="auto_approve_astrologers">
                                                Auto-Approve Astrologer Applicants
                                            </label>
                                        </div>
                                        <div class="text-muted small">
                                            If disabled, all astrologers require manual verification by an administrator.
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="min_experience_required">
                                        Minimum Required Experience (Years)
                                    </label>
                                    <div class="input-group">
                                        <input type="number"
                                               min="0"
                                               max="30"
                                               class="form-control @error('min_experience_required') is-invalid @enderror"
                                               id="min_experience_required"
                                               name="min_experience_required"
                                               value="{{ old('min_experience_required', $settings['min_experience_required'] ?? '2') }}"
                                               required>
                                        <span class="input-group-text">years</span>
                                    </div>
                                    <div class="form-text small">
                                        Eligibility threshold for onboarded consultants.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 4: System & Notice --}}
                <div class="tab-pane fade" id="tab-system" role="tabpanel">
                    <div class="section-card mb-4">
                        <div class="section-card__header">
                            <h5><i class="bi bi-shield-lock me-2 text-danger"></i>System Status & Broadcast</h5>
                        </div>
                        <div class="section-card__body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="system_status">Platform Operation Status</label>
                                    <select class="form-select @error('system_status') is-invalid @enderror"
                                            id="system_status"
                                            name="system_status"
                                            required>
                                        <option value="live" {{ old('system_status', $settings['system_status'] ?? 'live') === 'live' ? 'selected' : '' }}>
                                            🟢 Live (Accepting consultations)
                                        </option>
                                        <option value="maintenance" {{ old('system_status', $settings['system_status'] ?? 'live') === 'maintenance' ? 'selected' : '' }}>
                                            🟡 Maintenance Mode (Consultations paused)
                                        </option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold small" for="notice_banner">
                                        Top Notice / Announcement Banner
                                    </label>
                                    <textarea class="form-control @error('notice_banner') is-invalid @enderror"
                                              id="notice_banner"
                                              name="notice_banner"
                                              rows="3">{{ old('notice_banner', $settings['notice_banner'] ?? '') }}</textarea>
                                    <div class="form-text small">
                                        Broadcasted on the customer app and portal banner.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- /.tab-content --}}

            {{-- Save Button Bar --}}
            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary px-4">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary px-4 fw-bold">
                    <i class="bi bi-check2-circle me-2"></i>Save Configuration
                </button>
            </div>

        </div>{{-- /.col-lg-9 --}}

    </div>{{-- /.row --}}

</form>

@endsection

