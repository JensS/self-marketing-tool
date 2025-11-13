<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'platform_id',
        'external_id',
        'type',
        'title',
        'description',
        'url',
        'thumbnail_url',
        'target_audience',
        'call_to_action',
        'business_goal',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * Get the platform that owns the content item.
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    /**
     * Get the metrics for the content item.
     */
    public function contentMetrics(): HasMany
    {
        return $this->hasMany(ContentMetric::class);
    }

    /**
     * Get the leads sourced from this content item.
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'source_content_id');
    }
}
