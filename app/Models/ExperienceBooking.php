<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExperienceBooking extends Model
{
    protected $fillable = [
        'booking_number',
        'user_id',
        'package_id',
        'chef_id',
        'menu_id',
        'address_id',
        'booking_date',
        'start_time',
        'end_time',
        'guests',
        'location_notes',
        'fulfilment_location_mode',
        'venue_display',
        'subtotal',
        'addons_total',
        'total',
        'pricing_type_snapshot',
        'base_price_snapshot',
        'price_per_person_snapshot',
        'package_name_snapshot',
        'payment_status',
        'status',
        'assignment_status',
        'customer_notes',
        'travel_buffer_minutes',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'user_id' => 'integer',
        'package_id' => 'integer',
        'chef_id' => 'integer',
        'menu_id' => 'integer',
        'address_id' => 'integer',
        'travel_buffer_minutes' => 'integer',
        'subtotal' => 'decimal:2',
        'addons_total' => 'decimal:2',
        'total' => 'decimal:2',
        'base_price_snapshot' => 'decimal:2',
        'price_per_person_snapshot' => 'decimal:2',
        'guests' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Chef::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ExperienceBookingAddon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'experience_booking_id');
    }
}
