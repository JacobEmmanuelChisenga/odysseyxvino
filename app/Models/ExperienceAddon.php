<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ExperienceAddon extends Model
{
    protected $fillable = ['name', 'description', 'price', 'status'];

    protected $casts = [
        'price' => 'decimal:2',
        'status' => 'boolean',
    ];

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_addon')
            ->withPivot(['price_override', 'is_available'])
            ->withTimestamps();
    }
}
