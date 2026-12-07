<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperienceBookingAddon extends Model
{
    protected $fillable = [
        'experience_booking_id',
        'experience_addon_id',
        'name_snapshot',
        'quantity',
        'price_snapshot',
    ];

    protected $casts = [
        'price_snapshot' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(ExperienceBooking::class, 'experience_booking_id');
    }

    public function experienceAddon(): BelongsTo
    {
        return $this->belongsTo(ExperienceAddon::class);
    }
}
