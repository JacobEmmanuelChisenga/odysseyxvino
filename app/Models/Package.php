<?php

namespace App\Models;

use App\Support\ExperienceVenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'package_category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'package_type',
        'pricing_type',
        'base_price',
        'min_guests',
        'max_guests',
        'duration_minutes',
        'cover_image',
        'status',
        'requires_chef',
        'requires_date_time',
        'requires_location',
        'location_mode',
        'venue_name',
        'venue_address_line',
        'venue_city',
        'venue_area',
        'venue_directions',
        'requires_guest_count',
        'chef_selection_mode',
        'fixed_chef_id',
        'sort_order',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'requires_chef' => 'boolean',
        'requires_date_time' => 'boolean',
        'requires_location' => 'boolean',
        'requires_guest_count' => 'boolean',
        'min_guests' => 'integer',
        'max_guests' => 'integer',
        'duration_minutes' => 'integer',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(PackageCategory::class, 'package_category_id');
    }

    public function fixedChef(): BelongsTo
    {
        return $this->belongsTo(Chef::class, 'fixed_chef_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class)->orderBy('sort_order');
    }

    public function experienceAddons(): BelongsToMany
    {
        return $this->belongsToMany(ExperienceAddon::class, 'package_addon')
            ->withPivot(['price_override', 'is_available'])
            ->withTimestamps();
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'package_menu')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class);
    }

    public function resolvesLocationAtVenue(): bool
    {
        return ($this->location_mode ?? ExperienceVenue::MODE_AT_CUSTOMER) === ExperienceVenue::MODE_AT_VENUE;
    }

    public function resolvesLocationAtCustomer(): bool
    {
        return ! $this->resolvesLocationAtVenue();
    }

    public function isPublished(): bool
    {
        return $this->status === 'active';
    }
}
