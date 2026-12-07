<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChefAvailability extends Model
{
    protected $fillable = [
        'chef_id',
        'day_of_week',
        'date',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'chef_id' => 'integer',
        'day_of_week' => 'integer',
        'date' => 'date',
    ];

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Chef::class);
    }
}
