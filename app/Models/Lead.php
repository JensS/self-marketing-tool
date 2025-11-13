<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'source_platform_id',
        'source_content_id',
        'source_portfolio_item_id',
        'name',
        'email',
        'company',
        'inquiry_type',
        'budget_range',
        'status',
        'ideal_client_fit_score',
        'value',
        'notes',
        'contacted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ideal_client_fit_score' => 'integer',
            'value' => 'decimal:2',
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the lead.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the source platform for the lead.
     */
    public function sourcePlatform(): BelongsTo
    {
        return $this->belongsTo(Platform::class, 'source_platform_id');
    }

    /**
     * Get the source content item for the lead.
     */
    public function sourceContent(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class, 'source_content_id');
    }

    /**
     * Get the source portfolio item for the lead.
     */
    public function sourcePortfolioItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class, 'source_portfolio_item_id');
    }

    /**
     * Get the projects for the lead.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
