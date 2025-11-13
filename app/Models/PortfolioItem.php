<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PortfolioItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'project_title',
        'client_name',
        'is_client_anonymous',
        'category',
        'description',
        'thumbnail_url',
        'hero_image_url',
        'vimeo_url',
        'youtube_url',
        'website_url',
        'awards_received',
        'press_mentions',
        'is_featured',
        'production_cost',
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
            'is_client_anonymous' => 'boolean',
            'awards_received' => 'array',
            'press_mentions' => 'array',
            'is_featured' => 'boolean',
            'production_cost' => 'decimal:2',
            'published_at' => 'date',
        ];
    }

    /**
     * Get the user that owns the portfolio item.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the metrics for the portfolio item.
     */
    public function portfolioItemMetric(): HasOne
    {
        return $this->hasOne(PortfolioItemMetric::class);
    }

    /**
     * Get the leads attributed to this portfolio item.
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'source_portfolio_item_id');
    }

    /**
     * Get the award submissions for this portfolio item.
     */
    public function awardSubmissions(): HasMany
    {
        return $this->hasMany(AwardSubmission::class);
    }
}
