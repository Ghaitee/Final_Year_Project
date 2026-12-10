<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference',
        'customer_id',
        'venue_id',
        'court_id',
        'booking_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'hourly_rate',
        'subtotal',
        'total_amount',
        'status',
        'commission_rate',
        'commission_amount',
        'venue_net_amount',
        'commission_status',
        'expires_at',
        'notes',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'duration_minutes' => 'integer',
            'hourly_rate' => 'float',
            'subtotal' => 'float',
            'total_amount' => 'float',
            'commission_rate' => 'float',
            'commission_amount' => 'float',
            'venue_net_amount' => 'float',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
