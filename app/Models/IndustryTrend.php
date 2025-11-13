<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IndustryTrend extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'trend_type',
        'title',
        'description',
        'source_url',
        'relevance_score',
        'detected_at',
        'is_dismissed',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'relevance_score' => 'integer',
            'detected_at' => 'datetime',
            'is_dismissed' => 'boolean',
        ];
    }
}
