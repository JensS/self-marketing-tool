<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AIInsight extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ai_insights';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'insight_type',
        'title',
        'description',
        'actionable_recommendation',
        'data_snapshot',
        'priority',
        'is_read',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_snapshot' => 'array',
            'is_read' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the AI insight.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the todos generated from this insight.
     */
    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class, 'source_insight_id');
    }
}
