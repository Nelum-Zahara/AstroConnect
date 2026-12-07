<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Horoscope extends Model
{
    use HasFactory;

    protected $fillable = [
        'sign',
        'date',
        'date_range',
        'element',
        'lucky_color',
        'lucky_number',
        'mood',
        'prediction',
    ];

    protected function casts(): array
    {
        return [
            'date'         => 'date',
            'lucky_number' => 'integer',
        ];
    }
}
