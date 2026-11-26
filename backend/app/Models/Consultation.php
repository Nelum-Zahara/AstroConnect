<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'astrologer_id',
        'type',
        'status',
        'per_minute_rate',
        'duration_minutes',
        'total_amount',
        'started_at',
        'ended_at',
        'rating',
        'review',
    ];

    protected function casts(): array
    {
        return [
            'per_minute_rate'  => 'decimal:2',
            'total_amount'     => 'decimal:2',
            'duration_minutes' => 'integer',
            'rating'           => 'integer',
            'started_at'       => 'datetime',
            'ended_at'         => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function astrologer(): BelongsTo
    {
        return $this->belongsTo(Astrologer::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class)->orderBy('created_at');
    }
}

