<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorContent extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'competitor_content';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'competitor_id',
        'external_id',
        'type',
        'description',
        'url',
        'thumbnail_url',
        'engagement_rate',
        'likes',
        'comments',
        'views',
        'published_at',
        'analyzed_at',
        'ai_insights',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'engagement_rate' => 'decimal:2',
            'likes' => 'integer',
            'comments' => 'integer',
            'views' => 'integer',
            'published_at' => 'datetime',
            'analyzed_at' => 'datetime',
            'ai_insights' => 'array',
        ];
    }

    /**
     * Get the competitor that owns the content.
     */
    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }
}
