<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetworkingEvent extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'event_name',
        'event_date',
        'location',
        'contacts_made',
        'leads_generated',
        'notes',
        'time_invested_hours',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'contacts_made' => 'integer',
            'leads_generated' => 'integer',
            'time_invested_hours' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the networking event.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
