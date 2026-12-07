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
        'is_verified',
        'status',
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

