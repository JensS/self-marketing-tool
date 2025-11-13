<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioItemMetric extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'portfolio_item_id',
        'views',
        'inquiries_generated',
        'projects_won',
        'total_value_attributed',
        'last_updated',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'inquiries_generated' => 'integer',
            'projects_won' => 'integer',
            'total_value_attributed' => 'decimal:2',
            'last_updated' => 'datetime',
        ];
    }

    /**
     * Get the portfolio item that owns the metric.
     */
    public function portfolioItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class);
    }
}
