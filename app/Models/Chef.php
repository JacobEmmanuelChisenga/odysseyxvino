<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chef extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'bio',
        'photo',
        'rating',
        'status',
        'travel_buffer_minutes',
        'service_area',
    ];

    protected $casts = [
        'rating' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(ChefAvailability::class);
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(ChefUnavailability::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}
