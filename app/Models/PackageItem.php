<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageItem extends Model
{
    protected $fillable = [
        'package_id',
        'item_type',
        'wine_id',
        'menu_id',
        'experience_addon_id',
        'chef_id',
        'title',
        'description',
        'quantity',
        'included',
        'sort_order',
    ];

    protected $casts = [
        'included' => 'boolean',
        'quantity' => 'integer',
        'sort_order' => 'integer',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function wine(): BelongsTo
    {
        return $this->belongsTo(Wine::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function experienceAddon(): BelongsTo
    {
        return $this->belongsTo(ExperienceAddon::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Chef::class);
    }

    public function getLabelAttribute(): string
    {
        return match ($this->item_type) {
            'wine' => $this->wine?->name ?? 'Wine',
            'menu' => $this->menu?->name ?? 'Menu',
            'addon' => $this->experienceAddon?->name ?? 'Add-on',
            'chef_service' => $this->chef?->name ? "Chef: {$this->chef->name}" : ($this->title ?? 'Chef service'),
            default => $this->title ?? 'Service',
        };
    }
}
