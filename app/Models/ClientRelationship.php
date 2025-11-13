<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientRelationship extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'client_name',
        'client_email',
        'client_company',
        'first_project_date',
        'last_project_date',
        'total_projects_count',
        'total_value',
        'average_time_between_projects',
        'referrals_given_count',
        'relationship_status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_project_date' => 'date',
            'last_project_date' => 'date',
            'total_projects_count' => 'integer',
            'total_value' => 'decimal:2',
            'average_time_between_projects' => 'integer',
            'referrals_given_count' => 'integer',
        ];
    }

    /**
     * Get the user that owns the client relationship.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the projects for the client relationship.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
