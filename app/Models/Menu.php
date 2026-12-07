<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'starter',
        'main_course',
        'dessert',
        'status',
    ];

    protected $casts = ['status' => 'boolean'];

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_menu')
            ->withPivot('is_default')
            ->withTimestamps();
    }
}
