<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPositioning extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_positioning';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'ideal_client_profile',
        'ideal_project_types',
        'current_positioning_statement',
        'desired_positioning_statement',
        'time_availability_per_platform',
        'business_goals_current_quarter',
        'updated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ideal_client_profile' => 'array',
            'ideal_project_types' => 'array',
            'time_availability_per_platform' => 'array',
            'business_goals_current_quarter' => 'array',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the positioning.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
