<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Astrologer extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'avatar',
        'gender',
        'specialties',
        'languages',
        'experience_years',
        'per_minute_chat_rate',
        'per_minute_call_rate',
        'bio',
        'rating',
        'total_reviews',
        'total_consultations',
        'id_card_type',
        'id_card_number',
        'id_card_image',
        'verification_method',
        'verified_at',
        'status',
    ];

    /**
     * Attributes hidden from public API JSON serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'id_card_number',
        'id_card_image',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'specialties'          => 'array',
            'languages'            => 'array',
            'is_verified'          => 'boolean',
            'verified_at'          => 'datetime',
            'experience_years'     => 'integer',
            'total_reviews'        => 'integer',
            'total_consultations'  => 'integer',
            'per_minute_chat_rate' => 'decimal:2',
            'per_minute_call_rate' => 'decimal:2',
            'rating'               => 'decimal:2',
        ];
    }

    /**
     * Optional linked user account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Consultations handled by this astrologer.
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    /**
     * Scope for verified astrologers.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope for currently online astrologers.
     */
    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status', 'online');
    }

    /**
     * Scope for searching by keyword.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%")
              ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    /**
     * Get CSS badge class for the current status.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'online'  => 'badge-status--online',
            'busy'    => 'badge-status--busy',
            default   => 'badge-status--offline',
        };
    }

    /**
     * Pre-defined platform specialties list for filters & onboarding.
     */
    public static function availableSpecialties(): array
    {
        return [
            'Vedic Astrology',
            'Tarot Reading',
            'Numerology',
            'Vastu Shastra',
            'Palmistry',
            'Kundli Matching',
            'Prashna Kundli',
            'Lal Kitab',
            'Gemology',
            'Western Astrology',
        ];
    }

    /**
     * Supported identity card types for self-verification.
     *
     * @return array<string, string>
     */
    public static function availableIdCardTypes(): array
    {
        return [
            'aadhaar'         => 'Aadhaar Card',
            'pan'             => 'PAN Card',
            'passport'        => 'Passport',
            'driving_license' => 'Driving License',
            'voter_id'        => 'Voter ID',
        ];
    }

    /**
     * Masked identity card number for safe display (reveals last 4 characters).
     */
    public function getMaskedIdNumberAttribute(): ?string
    {
        if (empty($this->id_card_number)) {
            return null;
        }

        $clean = trim($this->id_card_number);
        $len   = strlen($clean);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', $len - 4) . substr($clean, -4);
    }

    /**
     * Complete automated self-verification after ID card upload/scan.
     */
    public function markVerifiedByIdCard(string $type, string $number, string $imagePath): void
    {
        $this->id_card_type        = $type;
        $this->id_card_number      = strtoupper(trim($number));
        $this->id_card_image       = $imagePath;
        $this->is_verified         = true;
        $this->verification_method = 'self_id_scan';
        $this->verified_at         = now();
        if ($this->status === 'offline') {
            $this->status = 'online';
        }
        $this->save();
    }

    /**
     * Pre-defined platform languages.
     */
    public static function availableLanguages(): array
    {
        return [
            'English',
            'Hindi',
            'Bengali',
            'Tamil',
            'Telugu',
            'Marathi',
            'Gujarati',
            'Kannada',
            'Malayalam',
            'Punjabi',
            'Urdu',
        ];
    }
}

